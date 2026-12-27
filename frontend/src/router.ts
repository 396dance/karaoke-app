import { createRouter, createWebHistory } from 'vue-router';
import { checkLoggedIn } from '@/api';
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
      path: '/songs/:id([1-9]\\d*)/edit',
      component: SongFormView,
      meta: { requiresAuth: true },
    },
    { path: '/:pathMatch(.*)*', redirect: '/songs' },
  ],
});

router.beforeEach(async (to) => {
  const loggedIn = await checkLoggedIn();
  if (to.meta.requiresAuth && !loggedIn) {
    return { path: '/login' };
  }
  if (to.path === '/login' && loggedIn) {
    return { path: '/songs' };
  }
});
