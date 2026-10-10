async function run() {
    const res = await fetch('http://localhost:5000/dashboard/api/crawls.php?action=download&format=json&id=35', {
        headers: { 'Cookie': 'PHPSESSID=mytestsession' }
    });
    const data = await res.json();
    console.log("Data length:", data.length);
    console.log("First key:", Object.keys(data[0])[0]);
}
run().catch(e => console.error("Error:", e));
