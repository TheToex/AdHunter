import socket
import select
import threading
import logging
import time
import base64

logger = logging.getLogger("ProxyBridge")

_bridge_instance = None
_bridge_lock = threading.RLock()

def recv_exact(sock: socket.socket, n: int):
    buf = bytearray()
    while len(buf) < n:
        try:
            chunk = sock.recv(n - len(buf))
        except Exception:
            return None
        if not chunk:
            return None
        buf.extend(chunk)
    return bytes(buf)

class SOCKS5AuthBridge:
    def __init__(self, up_type: str, up_host: str, up_port: int, username: str = "", password: str = "", local_port: int = 23080):
        self.up_type = str(up_type).lower()
        self.up_host = up_host
        self.up_port = int(up_port)
        self.username = username or ""
        self.password = password or ""
        self.local_port = int(local_port)
        self.server = None
        self.running = False

    def start(self):
        with _bridge_lock:
            if self.running:
                return self.local_port

            for port in [self.local_port, self.local_port + 1, self.local_port + 2]:
                s = None
                try:
                    s = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
                    s.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
                    s.bind(('127.0.0.1', port))
                    s.listen(100)
                    self.server = s
                    self.local_port = port
                    self.running = True
                    break
                except OSError:
                    if s:
                        try: s.close()
                        except: pass
                    try:
                        test_sock = socket.socket()
                        test_sock.settimeout(0.5)
                        test_sock.connect(('127.0.0.1', port))
                        test_sock.close()
                        self.local_port = port
                        self.running = True
                        return self.local_port
                    except Exception:
                        continue

            if not self.running:
                raise RuntimeError(f"Unable to bind local proxy bridge on 127.0.0.1 around port {self.local_port}")
            
            thread = threading.Thread(target=self._accept_loop, daemon=True, name="ProxyBridgeAcceptLoop")
            thread.start()
            logger.info(f"Local Proxy Bridge started on 127.0.0.1:{self.local_port} -> Upstream {self.up_type.upper()} {self.up_host}:{self.up_port} (auth: {'yes' if self.username else 'no'})")
            return self.local_port

    def stop(self):
        with _bridge_lock:
            self.running = False
            if self.server:
                try:
                    self.server.close()
                except Exception:
                    pass
                self.server = None
            logger.info("Local Proxy Bridge stopped.")

    def _accept_loop(self):
        while self.running:
            try:
                client, _ = self.server.accept()
                t = threading.Thread(target=self._handle_client, args=(client,), daemon=True)
                t.start()
            except Exception:
                if not self.running:
                    break
                time.sleep(0.1)

    def _connect_upstream_socks5(self, dest_host: str, dest_port: int, timeout: int = 30) -> socket.socket:
        remote = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        remote.settimeout(timeout)
        remote.connect((self.up_host, self.up_port))

        if self.username and self.password:
            # Send method 0x02 (Username/Password)
            remote.sendall(b'\x05\x01\x02')
            resp = recv_exact(remote, 2)
            if not resp or resp != b'\x05\x02':
                remote.close()
                raise RuntimeError(f"SOCKS5 upstream rejected auth method (got {resp})")

            u_bytes = self.username.encode('utf-8')
            p_bytes = self.password.encode('utf-8')
            auth_pkg = b'\x01' + bytes([len(u_bytes)]) + u_bytes + bytes([len(p_bytes)]) + p_bytes
            remote.sendall(auth_pkg)
            auth_resp = recv_exact(remote, 2)
            if not auth_resp or auth_resp != b'\x01\x00':
                remote.close()
                raise RuntimeError(f"SOCKS5 upstream authentication failed (got {auth_resp})")
        else:
            remote.sendall(b'\x05\x01\x00')
            resp = recv_exact(remote, 2)
            if not resp or resp != b'\x05\x00':
                remote.close()
                raise RuntimeError(f"SOCKS5 upstream rejected anonymous connection (got {resp})")

        # CONNECT request
        try:
            ip_bytes = socket.inet_aton(dest_host)
            req = b'\x05\x01\x00\x01' + ip_bytes + int(dest_port).to_bytes(2, 'big')
        except OSError:
            domain_bytes = dest_host.encode('utf-8')
            req = b'\x05\x01\x00\x03' + bytes([len(domain_bytes)]) + domain_bytes + int(dest_port).to_bytes(2, 'big')

        remote.sendall(req)
        conn_resp = recv_exact(remote, 4)
        if not conn_resp or conn_resp[0] != 5 or conn_resp[1] != 0:
            rep = conn_resp[1] if conn_resp else "None"
            remote.close()
            raise RuntimeError(f"SOCKS5 upstream CONNECT to {dest_host}:{dest_port} failed (code={rep})")

        # Drain BND.ADDR and BND.PORT
        atyp = conn_resp[3]
        if atyp == 1:
            recv_exact(remote, 6)
        elif atyp == 3:
            len_b = recv_exact(remote, 1)
            if len_b:
                recv_exact(remote, len_b[0] + 2)
        elif atyp == 4:
            recv_exact(remote, 18)

        return remote

    def _connect_upstream_http(self, dest_host: str, dest_port: int, timeout: int = 30) -> socket.socket:
        remote = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
        remote.settimeout(timeout)
        remote.connect((self.up_host, self.up_port))

        req_lines = [
            f"CONNECT {dest_host}:{dest_port} HTTP/1.1",
            f"Host: {dest_host}:{dest_port}",
            "Proxy-Connection: Keep-Alive"
        ]
        if self.username:
            cred = base64.b64encode(f"{self.username}:{self.password}".encode()).decode()
            req_lines.append(f"Proxy-Authorization: Basic {cred}")
        req_lines.append("\r\n")

        remote.sendall("\r\n".join(req_lines).encode())
        resp = remote.recv(4096)
        if not resp or (b" 200 " not in resp and not resp.startswith(b"HTTP/1.1 200") and not resp.startswith(b"HTTP/1.0 200")):
            remote.close()
            raise RuntimeError(f"HTTP CONNECT upstream proxy response failed: {resp[:100]}")
        return remote

    def _handle_client(self, client: socket.socket):
        remote = None
        try:
            client.settimeout(15)

            # 1. SOCKS5 Greeting from client
            hdr = recv_exact(client, 2)
            if not hdr or hdr[0] != 5:
                client.close()
                return
            nmethods = hdr[1]
            methods = recv_exact(client, nmethods)
            if methods is None:
                client.close()
                return

            # Accept NO_AUTH (0x00) so browser doesn't prompt for auth
            client.sendall(b'\x05\x00')

            # 2. SOCKS5 Request from client
            req = recv_exact(client, 4)
            if not req or req[0] != 5 or req[1] != 1:  # 1 = CONNECT
                client.close()
                return

            atyp = req[3]
            if atyp == 1:  # IPv4
                raw_ip = recv_exact(client, 4)
                if not raw_ip: client.close(); return
                dest_host = socket.inet_ntoa(raw_ip)
            elif atyp == 3:  # Domain name
                len_byte = recv_exact(client, 1)
                if not len_byte: client.close(); return
                domain_len = len_byte[0]
                raw_domain = recv_exact(client, domain_len)
                if not raw_domain: client.close(); return
                dest_host = raw_domain.decode('utf-8', errors='ignore')
            elif atyp == 4:  # IPv6
                raw_ip = recv_exact(client, 16)
                if not raw_ip: client.close(); return
                dest_host = socket.inet_ntop(socket.AF_INET6, raw_ip)
            else:
                client.close()
                return

            port_bytes = recv_exact(client, 2)
            if not port_bytes:
                client.close()
                return
            dest_port = int.from_bytes(port_bytes, 'big')

            # 3. Connect to upstream using standard socket connection
            try:
                if self.up_type == 'socks5':
                    remote = self._connect_upstream_socks5(dest_host, dest_port, timeout=35)
                else:
                    remote = self._connect_upstream_http(dest_host, dest_port, timeout=35)
            except Exception as e:
                logger.warning(f"Bridge failed to connect to {dest_host}:{dest_port} via upstream: {e}")
                try:
                    client.sendall(b'\x05\x05\x00\x01\x00\x00\x00\x00\x00\x00')
                except Exception:
                    pass
                client.close()
                return

            # 4. Reply success to client
            client.sendall(b'\x05\x00\x00\x01\x00\x00\x00\x00\x00\x00')

            # 5. Bidirectional piping using select with blocking timeout
            client.settimeout(60)
            remote.settimeout(60)

            sockets = [client, remote]
            while sockets:
                try:
                    rlist, _, xlist = select.select(sockets, [], sockets, 60.0)
                except Exception:
                    break
                if xlist:
                    break
                if not rlist:
                    # 60s idle timeout
                    break

                closed = False
                for s in rlist:
                    other = remote if s is client else client
                    try:
                        data = s.recv(65536)
                    except Exception:
                        data = None

                    if data:
                        try:
                            other.sendall(data)
                        except Exception:
                            closed = True
                            break
                    else:
                        try:
                            other.shutdown(socket.SHUT_WR)
                        except Exception:
                            pass
                        if s in sockets:
                            sockets.remove(s)
                        if len(sockets) == 0:
                            closed = True
                            break
                if closed:
                    break
        except Exception as e:
            logger.error(f"Bridge client handler exception: {e}")
        finally:
            try:
                if client: client.close()
            except Exception: pass
            try:
                if remote: remote.close()
            except Exception: pass


def start_proxy_bridge(up_type: str, up_host: str, up_port: int, username: str = "", password: str = "", local_port: int = 23080) -> int:
    global _bridge_instance
    with _bridge_lock:
        if _bridge_instance is not None:
            # Check if upstream matches
            if (
                _bridge_instance.up_type == str(up_type).lower() and
                _bridge_instance.up_host == up_host and
                _bridge_instance.up_port == int(up_port) and
                _bridge_instance.username == (username or "") and
                _bridge_instance.password == (password or "") and
                _bridge_instance.running
            ):
                return _bridge_instance.local_port
            
            _bridge_instance.stop()
            _bridge_instance = None

        _bridge_instance = SOCKS5AuthBridge(up_type, up_host, up_port, username, password, local_port)
        return _bridge_instance.start()


def stop_proxy_bridge():
    global _bridge_instance
    with _bridge_lock:
        if _bridge_instance is not None:
            _bridge_instance.stop()
            _bridge_instance = None
