import '@/bootstrap';

import { toFormattedDate } from '@/service/util';
import { VueQueryPlugin } from '@tanstack/vue-query';
import { queryClient } from '@/service/vue-query';
import { createPinia } from 'pinia';
import { createApp } from 'vue';
import { FLAGS } from '@/config/featureFlags';

import nProgress from 'nprogress';
import router from '@/router/index';
import App from '@/App.vue';

import 'nprogress/nprogress.css';

const application = createApp(App);
const pinia = createPinia();

if (FLAGS.USE_NPROGRESS) {
    nProgress.configure({
        showSpinner: false,
        parent: '#nprogress-container',
    });
}

application.use(router);
application.use(pinia);
application.use(VueQueryPlugin, { queryClient });

application.mount('#app');

if (FLAGS.PRE_WARM_DATE_FORMATTERS) {
    const warmDateFormatters = () => {
        toFormattedDate(new Date(), false, { year: 'numeric', month: '2-digit', day: '2-digit' });
        toFormattedDate(new Date());
    };

    if (typeof requestIdleCallback === 'function') requestIdleCallback(warmDateFormatters);
    else setTimeout(warmDateFormatters, 0);
}
