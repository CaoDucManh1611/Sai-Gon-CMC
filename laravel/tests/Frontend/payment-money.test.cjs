const {test} = require('node:test');
const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {join} = require('node:path');
const {runInNewContext} = require('node:vm');
const partial = name => readFileSync(join(__dirname, '../../resources/views/staff/partials', name + '.blade.php'), 'utf8').match(/<script>([\s\S]*?)<\/script>/)[1];

function subtotal(amounts) {
    const requiredTotal = {};
    const rows = amounts.map(amount => {
        const fields = {
            '[data-installment-trigger]': {value: 'before_issue'},
            '[data-date-field]': {querySelector: () => ({})},
            '[data-days-field]': {querySelector: () => ({})},
            '[data-required-before-issue]': {checked: true},
            '[data-installment-amount]': {value: amount},
            '[data-sequence]': {},
            'input[name$="[label]"]': {value: 'Đợt thanh toán 1'},
        };
        return {querySelector: key => fields[key], querySelectorAll: () => []};
    });
    const fields = {'[data-installment-rows]': {querySelectorAll: () => rows}, '[data-installment-template]': {}, '[data-required-total]': requiredTotal};
    const editor = {querySelector: key => fields[key], addEventListener() {}};
    runInNewContext(partial('payment-installment-editor'), {document: {addEventListener: (_, fn) => fn(), querySelectorAll: () => [editor]}});
    return requiredTotal.value;
}

function allocation(amount, remaining) {
    let inputHandler;
    const input = {value: amount, addEventListener: (_, fn) => {inputHandler = fn;}};
    const items = [];
    const list = {
        _html: '', replaceChildren: () => items.splice(0), append: item => items.push(item),
        set innerHTML(value) { this._html = value; },
        get textContent() { return this._html.replace(/<[^>]*>/g, ''); },
    };
    const status = {};
    const preview = {
        closest: () => ({querySelector: () => input}),
        querySelector: key => key === '[data-allocation-preview-list]' ? list : status,
        dataset: {installments: JSON.stringify([{sequence: 1, label: 'Đợt 1', remaining}])},
    };
    runInNewContext(partial('payment-allocation-preview'), {document: {
        addEventListener: (_, fn) => fn(), querySelectorAll: () => [preview], createElement: () => ({}),
    }});
    inputHandler();
    return {items: items.length ? items.map(item => item.textContent) : (list.textContent ? [list.textContent] : []), status: status.textContent};
}

test('editor sums integer VND exactly, including amounts larger than JS safe integers', () => {
    assert.equal(subtotal(['4', '25']), '29');
    assert.equal(subtotal(['100.00', '1']), '101');
    assert.equal(subtotal(['1234567890123456', '1']), '1234567890123457');
    assert.equal(subtotal(['0']), '0');
});
for (const invalid of ['1e2', '4.5', '4.501']) {
    test(`editor does not convert invalid amount ${invalid}`, () => assert.equal(subtotal([invalid]), ''));
    test(`preview rejects invalid amount ${invalid}`, () => assert.deepEqual(allocation(invalid, '1000.00').items, ['Số tiền phải là số nguyên VND.']));
}
test('preview preserves large whole VND and detects an overpayment exactly', () => {
    const result = allocation('1234567890123457', '1234567890123456.00');
    assert.deepEqual(result.items, ['1. Đợt 1: 1.234.567.890.123.456 ₫']);
    assert.match(result.status, /1 ₫/);
});
test('preview accepts only whole VND', () => {
    const result = allocation('45', '45.00');
    assert.deepEqual(result.items, ['1. Đợt 1: 45 ₫']);
    assert.equal(result.status, 'Số tiền sẽ được phân bổ hết vào lịch trên.');
});
