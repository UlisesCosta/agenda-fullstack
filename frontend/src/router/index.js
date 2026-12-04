import { createRouter, createWebHashHistory } from 'vue-router'

import AppLayout from '@/layouts/AppLayout.vue'
import { useAuthStore } from '@/stores/auth'

const rutas = [
  {
    path: '/login',
    name: 'login',
    component: () => import('@/views/LoginView.vue'),
    meta: { soloInvitado: true, titulo: 'Iniciar sesión' },
  },
  {
    path: '/registro',
    name: 'registro',
    component: () => import('@/views/RegistroView.vue'),
    meta: { soloInvitado: true, titulo: 'Crear cuenta' },
  },
  {
    path: '/',
    component: AppLayout,
    meta: { requiereAuth: true },
    children: [
      {
        path: '',
        name: 'contactos',
        component: () => import('@/views/ContactosListView.vue'),
        meta: { titulo: 'Mis contactos' },
      },
      {
        path: 'contactos/nuevo',
        name: 'contacto-crear',
        component: () => import('@/views/ContactoFormView.vue'),
        meta: { titulo: 'Nuevo contacto' },
      },
      {
        path: 'contactos/:id(\\d+)',
        name: 'contacto-detalle',
        component: () => import('@/views/ContactoDetalleView.vue'),
        meta: { titulo: 'Detalle del contacto' },
      },
      {
        path: 'contactos/:id(\\d+)/editar',
        name: 'contacto-editar',
        component: () => import('@/views/ContactoFormView.vue'),
        meta: { titulo: 'Editar contacto' },
      },
      {
        path: 'perfil',
        name: 'perfil',
        component: () => import('@/views/PerfilView.vue'),
        meta: { titulo: 'Mi perfil' },
      },
    ],
  },
  {
    // Cualquier otra ruta vuelve al inicio; la guarda decide si es login.
    path: '/:camino(.*)*',
    redirect: { name: 'contactos' },
  },
]

const router = createRouter({
  history: createWebHashHistory(),
  routes: rutas,
  scrollBehavior: () => ({ top: 0 }),
})

router.beforeEach((destino) => {
  const auth = useAuthStore()

  // Ruta protegida sin sesion -> login, guardando a donde va
  if (destino.meta.requiereAuth && !auth.autenticado) {
    return { name: 'login', query: { redirigir: destino.fullPath } }
  }

  // Con sesion activa, login y registro no tienen sentido.
  if (destino.meta.soloInvitado && auth.autenticado) {
    return { name: 'contactos' }
  }

  return true
})

router.afterEach((destino) => {
  document.title = destino.meta.titulo
    ? `${destino.meta.titulo} · Agenda de Contactos`
    : 'Agenda de Contactos'
})

export default router
