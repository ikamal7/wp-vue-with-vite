import routes from './routes';
import { createWebHashHistory, createRouter } from 'vue-router';
import advancedAuthorBox from './bits/AppMixins';

const router = createRouter({
	history: createWebHashHistory(),
	routes
});

const framework = new advancedAuthorBox();

framework.app.config.globalProperties.appVars = window.advancedAuthorBoxAdmin;

window.advancedAuthorBoxApp = framework.app.use(router).mount('#advancedauthorbox_app');

router.afterEach((to, from) => {
	document.querySelectorAll('.advancedauthorbox_menu_item').forEach(el => el.classList.remove('active'));
	
	let active = to.meta.active;
	if (active) {
		let activeElement = document.querySelector(`.advancedauthorbox_main-menu-items li[data-key="${active}"]`);
		if (activeElement) {
			activeElement.classList.add('active');
		}
	}
});