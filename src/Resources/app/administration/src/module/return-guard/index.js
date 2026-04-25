import './page/return-guard-dashboard';
import './page/return-guard-customers';
import './page/return-guard-products';
import './page/return-guard-categories';

import deDE from './snippet/de-DE.json';
import enGB from './snippet/en-GB.json';

Shopware.Module.register('return-guard', {
    type: 'plugin',
    name: 'return-guard',
    title: 'return-guard.general.mainMenuItemGeneral',
    description: 'return-guard.general.descriptionTextModule',
    color: '#ffb75d',
    icon: 'regular-chart-line',
    favicon: 'icon-module-marketing.svg',

    snippets: {
        'en-GB': enGB,
        'de-DE': deDE,
    },

    routes: {
        dashboard: {
            component: 'return-guard-dashboard',
            path: 'dashboard',
        },
        customers: {
            component: 'return-guard-customers',
            path: 'customers',
        },
        products: {
            component: 'return-guard-products',
            path: 'products',
        },
        categories: {
            component: 'return-guard-categories',
            path: 'categories',
        },
    },

    navigation: [{
        id: 'return-guard',
        label: 'return-guard.general.mainMenuItemGeneral',
        color: '#ffb75d',
        path: 'return.guard.dashboard',
        icon: 'regular-chart-line',
        parent: 'sw-marketing',
        position: 100,
    }],
});