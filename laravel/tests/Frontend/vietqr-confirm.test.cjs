const assert = require('node:assert/strict');
const {readFileSync} = require('node:fs');
const {runInNewContext} = require('node:vm');
const source = readFileSync('resources/views/staff/vietqr.blade.php', 'utf8');
const script = [...source.matchAll(/<script>([\s\S]*?)<\/script>/g)].at(-1)[1];
const handlers = {}, formHandlers = {};
let shown = 0, hidden = 0, submitted = 0;
const button = {addEventListener: (name, fn) => {handlers[name] = fn;}};
const element = {querySelector: () => button, addEventListener: (name, fn) => {handlers[name] = fn;}};
const form = {addEventListener: (name, fn) => {formHandlers[name] = fn;}, reportValidity: () => true,
 requestSubmit() { let prevented = false; formHandlers.submit({preventDefault(){prevented = true;}}); if (!prevented) submitted++; }};
runInNewContext(script, {document: {addEventListener: (_, fn) => fn(), getElementById: () => element, querySelectorAll: () => [form]},
 bootstrap: {Modal: class {show(){shown++;} hide(){hidden++;}}}});
form.requestSubmit(); assert.equal(shown, 1); assert.equal(submitted, 0);
handlers['hidden.bs.modal'](); handlers.click(); assert.equal(submitted, 0);
form.requestSubmit(); handlers.click(); assert.equal(submitted, 1); assert.equal(hidden, 1);
console.log('PASS: open does not submit; cancel does not submit; approval submits once');
