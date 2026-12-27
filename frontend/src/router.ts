import { createRouter, createWebHistory } from 'vue-router';
import { isLoggedIn } from '@/api';
import LoginView from '@/views/LoginView.vue';
import SongListView from '@/views/SongListView.vue';
import SongFormView from '@/views/SongFormView.vue';

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', redirect: '/songs' },
    { path: '/login', component: LoginView },
    { path: '/songs', component: SongListView, meta: { requiresAuth: true } },
    {
      path: '/songs/new',
      component: SongFormView,
      meta: { requiresAuth: true },
    },
    {
      path: '/songs/:id/edit',
      component: SongFormView,
      meta: { requiresAuth: true },
    },
    { path: '/:pathMatch(.*)*', redirect: '/songs' },
  ],
});

router.beforeEach((to) => {
  if (to.meta.requiresAuth && !isLoggedIn()) {
    return { path: '/login' };
  }
  if (to.path === '/login' && isLoggedIn()) {
    return { path: '/songs' };
  }
});

router.afterEach((to) => {
  if (to.path === '/login' && isLoggedIn()) {
    void router.replace('/songs');
  }
});
