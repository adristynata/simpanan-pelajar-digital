import Alpine from 'alpinejs';
import { createApp } from 'vue';

window.Alpine = Alpine;
Alpine.start();

// Mount Vue 3 components on any element with [data-vue-component]
const vueModules = import.meta.glob('./components/**/*.vue', { eager: true });
const components = {};

for (const [path, module] of Object.entries(vueModules)) {
    const name = path
        .split('/')
        .pop()
        .replace(/\.vue$/, '');
    components[name] = module.default;
}

document.querySelectorAll('[data-vue-component]').forEach((el) => {
    const componentName = el.getAttribute('data-vue-component');
    const Component = components[componentName];
    if (!Component) {
        return;
    }
    const rawProps = el.getAttribute('data-vue-props');
    const props = rawProps ? JSON.parse(rawProps) : {};
    createApp(Component, props).mount(el);
});
