class ApexCharts {
    constructor(el, options) {
        if (!el) throw new Error("Element not found");
        this.el = el;
    }
    render() {}
}
function test() { console.log('test called'); }
new ApexCharts(null, {}).render();
