<script setup>
import { computed, onMounted, ref, nextTick } from 'vue';

const state = ref({
  user: null,
  token: localStorage.getItem('auth_token'),
  products: [],
  cart: null,
  loading: false,
  error: null,
  cartUpdating: false,
  catalogPageInfo: null,
  loadingMore: false,
});

const authForm = ref({
  mode: 'login',
  name: '',
  email: '',
  password: '',
});

const formatMoney = (cents) => {
  const value = Number(cents || 0) / 100;
  return value.toLocaleString(undefined, { style: 'currency', currency: 'USD' });
};

async function gql(query, variables = {}) {
  const headers = {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  };

  if (state.value.token) {
    headers['Authorization'] = `Bearer ${state.value.token}`;
  }

  const res = await fetch('/graphql', {
    method: 'POST',
    headers,
    body: JSON.stringify({ query, variables }),
  });

  const json = await res.json();
  if (json.errors?.length) {
    throw new Error(json.errors[0].message || 'GraphQL error');
  }
  return json.data;
}

async function loadCatalog() {
  state.value.loading = true;
  state.value.error = null;
  try {
    const data = await gql(`query { catalog(first: 25) { edges { node { id name price_cents category image_url } cursor } pageInfo { hasNextPage endCursor } } }`);
    state.value.products = data.catalog.edges.map(e => e.node);
    state.value.catalogPageInfo = data.catalog.pageInfo;
  } catch (e) {
    state.value.error = e.message;
  } finally {
    state.value.loading = false;
  }
}

async function loadMoreCatalog() {
  if (!state.value.catalogPageInfo?.hasNextPage || state.value.loadingMore) return;
  state.value.loadingMore = true;
  try {
    const data = await gql(
      `query LoadMore($first: Int!, $after: String!) { catalog(first: $first, after: $after) { edges { node { id name price_cents category image_url } cursor } pageInfo { hasNextPage endCursor } } }`,
      { first: 25, after: state.value.catalogPageInfo.endCursor }
    );
    state.value.products.push(...data.catalog.edges.map(e => e.node));
    state.value.catalogPageInfo = data.catalog.pageInfo;
  } catch (e) {
    state.value.error = e.message;
  } finally {
    state.value.loadingMore = false;
  }
}

async function loadCart() {
  state.value.error = null;
  try {
    const data = await gql(`query { cart { id total_cents items { id product_id quantity unit_price_cents product_title line_total_cents } } }`);
    state.value.cart = data.cart;
  } catch {
    state.value.cart = null;
  }
}

async function loadMe() {
  if (!state.value.token) {
    return;
  }

  try {
    const data = await gql(`query { me { id name email } }`);
    state.value.user = data.me;
    await loadCart();
  } catch {
    state.value.user = null;
    state.value.cart = null;
    state.value.token = null;
    localStorage.removeItem('auth_token');
  }
}

async function addToCart(productId) {
  state.value.error = null;
  try {
    const data = await gql(
      `mutation Add($productId: ID!, $quantity: Int!) { addToCart(productId: $productId, quantity: $quantity) { id total_cents items { id product_id quantity unit_price_cents product_title line_total_cents } } }`,
      { productId, quantity: 1 }
    );
    state.value.cart = data.addToCart;

    await loadCart();
  } catch (e) {
    state.value.error = e.message;
  }
}

async function updateQty(productId, quantity) {
  state.value.error = null;
  if (state.value.cartUpdating) {
    return;
  }
  try {
    state.value.cartUpdating = true;
    const data = await gql(
      `mutation Upd($productId: ID!, $quantity: Int!) { updateCartItemQuantity(productId: $productId, quantity: $quantity) { id total_cents items { id product_id quantity unit_price_cents product_title line_total_cents } } }`,
      { productId, quantity }
    );
    state.value.cart = data.updateCartItemQuantity;

    await loadCart();
  } catch (e) {
    state.value.error = e.message;
  } finally {
    state.value.cartUpdating = false;
  }
}

async function checkout() {
  state.value.error = null;
  try {
    const data = await gql(`mutation { checkout { id total_cents created_at items { id product_id quantity unit_price_cents product_title line_total_cents } } }`);
    await loadCart();
    alert(`Order #${data.checkout.id} placed. Total: ${formatMoney(data.checkout.total_cents)}`);
  } catch (e) {
    state.value.error = e.message;
  }
}

async function login() {
  state.value.error = null;
  try {
    const data = await gql(
      `mutation Login($email: String!, $password: String!) { login(email: $email, password: $password) { token user { id name email } } }`,
      { email: authForm.value.email, password: authForm.value.password }
    );
    state.value.user = data.login.user;
    state.value.token = data.login.token;
    localStorage.setItem('auth_token', data.login.token);
    await loadCart();
  } catch (e) {
    state.value.error = e.message;
  }
}

async function register() {
  state.value.error = null;
  try {
    const data = await gql(
      `mutation Register($name: String!, $email: String!, $password: String!) { register(name: $name, email: $email, password: $password) { token user { id name email } } }`,
      { name: authForm.value.name, email: authForm.value.email, password: authForm.value.password }
    );
    state.value.user = data.register.user;
    state.value.token = data.register.token;
    localStorage.setItem('auth_token', data.register.token);
    await loadCart();
  } catch (e) {
    state.value.error = e.message;
  }
}

async function logout() {
  state.value.error = null;
  try {
    await gql(`mutation { logout }`);
    state.value.user = null;
    state.value.cart = null;
    state.value.token = null;
    localStorage.removeItem('auth_token');
  } catch (e) {
    state.value.error = e.message;
  }
}

const cartItems = computed(() => state.value.cart?.items || []);

const loadMoreTrigger = ref(null);

onMounted(async () => {
  await loadMe();
  await loadCatalog();

  nextTick(() => {
    if (!loadMoreTrigger.value) return;
    const observer = new IntersectionObserver((entries) => {
      if (entries[0].isIntersecting) {
        loadMoreCatalog();
      }
    }, { threshold: 1.0 });
    observer.observe(loadMoreTrigger.value);
  });
});
</script>

<template>
  <div class="min-h-screen bg-slate-50 text-slate-900">
    <div class="mx-auto max-w-6xl px-4 py-10">
      <header class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <h1 class="text-2xl font-semibold tracking-tight">Mini E-commerce</h1>
          <p class="mt-1 text-sm text-slate-600">Laravel + Lighthouse + Vue + Sanctum (token)</p>
        </div>

        <div class="flex items-center gap-3">
          <div v-if="state.user" class="text-sm text-slate-700">
            Logged in as <span class="font-medium">{{ state.user.name }}</span>
          </div>

          <button
            v-if="state.user"
            type="button"
            class="inline-flex items-center justify-center rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
            @click="logout"
          >
            Logout
          </button>
        </div>
      </header>

      <div v-if="state.error" class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        {{ state.error }}
      </div>

      <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <section class="lg:col-span-2">
          <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-semibold">Products</h2>
            <button
              type="button"
              class="inline-flex items-center justify-center rounded-md bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm ring-1 ring-inset ring-slate-200 hover:bg-slate-50"
              @click="loadCatalog"
            >
              Refresh
            </button>
          </div>

          <div v-if="state.loading" class="rounded-lg border border-slate-200 bg-white px-4 py-3 text-sm text-slate-600">
            Loading…
          </div>

          <div v-else>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
              <div v-for="p in state.products" :key="p.id" class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="flex items-start justify-between gap-3">
                  <div>
                    <div class="font-medium leading-6">{{ p.name }}</div>
                    <div v-if="p.category" class="mt-1 text-xs text-slate-500">{{ p.category }}</div>
                    <div class="mt-1 text-sm text-slate-600">{{ formatMoney(p.price_cents) }}</div>
                  </div>
                </div>

                <div v-if="p.image_url" class="mt-4 overflow-hidden rounded-lg ring-1 ring-inset ring-slate-200">
                  <img :src="p.image_url" :alt="p.name" class="h-40 w-full object-cover" loading="lazy" />
                </div>

                <button
                  type="button"
                  class="mt-4 inline-flex w-full items-center justify-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-400 focus:ring-offset-2"
                  @click="addToCart(p.id)"
                >
                  Add to cart
                </button>
              </div>
            </div>

            <div
              v-if="state.catalogPageInfo?.hasNextPage"
              ref="loadMoreTrigger"
              class="mt-6 flex justify-center py-4 text-sm text-slate-600"
            >
              <div v-if="state.loadingMore">Loading more…</div>
              <div v-else>Scroll for more</div>
            </div>
          </div>
        </section>

        <aside class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
          <h2 class="text-lg font-semibold">Cart</h2>
          <p class="mt-1 text-sm text-slate-600">Server-side cart tied to your account.</p>

          <div v-if="!state.user" class="mt-4">
            <div class="mb-4 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
              Login to add items and checkout.
            </div>

            <div class="mb-4 grid grid-cols-2 gap-2 rounded-lg bg-slate-100 p-1">
              <button
                type="button"
                class="rounded-md px-3 py-2 text-sm font-medium"
                :class="authForm.mode === 'login' ? 'bg-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                @click="authForm.mode = 'login'"
              >
                Login
              </button>
              <button
                type="button"
                class="rounded-md px-3 py-2 text-sm font-medium"
                :class="authForm.mode === 'register' ? 'bg-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                @click="authForm.mode = 'register'"
              >
                Register
              </button>
            </div>

            <div v-if="authForm.mode === 'register'" class="mb-3">
              <label class="block text-xs font-medium text-slate-700">Name</label>
              <input
                v-model="authForm.name"
                class="mt-1 w-full rounded-md bg-white px-3 py-2 text-sm shadow-sm ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                autocomplete="name"
              />
            </div>

            <div class="mb-3">
              <label class="block text-xs font-medium text-slate-700">Email</label>
              <input
                v-model="authForm.email"
                class="mt-1 w-full rounded-md bg-white px-3 py-2 text-sm shadow-sm ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                autocomplete="email"
              />
            </div>

            <div class="mb-4">
              <label class="block text-xs font-medium text-slate-700">Password</label>
              <input
                v-model="authForm.password"
                type="password"
                class="mt-1 w-full rounded-md bg-white px-3 py-2 text-sm shadow-sm ring-1 ring-inset ring-slate-200 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-400"
                autocomplete="current-password"
              />
            </div>

            <button
              v-if="authForm.mode === 'login'"
              type="button"
              class="inline-flex w-full items-center justify-center rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
              @click="login"
            >
              Login
            </button>

            <button
              v-else
              type="button"
              class="inline-flex w-full items-center justify-center rounded-md bg-slate-900 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-400 focus:ring-offset-2"
              @click="register"
            >
              Register
            </button>
          </div>

          <div v-else class="mt-4">
            <div class="mb-3 flex items-center justify-between">
              <button
                type="button"
                class="inline-flex items-center justify-center rounded-md bg-white px-3 py-2 text-sm font-medium text-slate-700 shadow-sm ring-1 ring-inset ring-slate-200 hover:bg-slate-50"
                @click="loadCart"
              >
                Refresh
              </button>
              <div class="text-sm font-semibold">{{ state.cart ? formatMoney(state.cart.total_cents) : '' }}</div>
            </div>

            <div v-if="!state.cart" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
              No cart loaded.
            </div>

            <div v-else>
              <div v-if="cartItems.length === 0" class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                Cart is empty.
              </div>

              <div v-else class="space-y-3">
                <div v-for="item in cartItems" :key="item.id" class="rounded-lg border border-slate-200 p-3">
                  <div class="flex items-start justify-between gap-3">
                    <div>
                      <div class="text-sm font-medium">{{ item.product_title }}</div>
                      <div class="mt-0.5 text-xs text-slate-600">Unit: {{ formatMoney(item.unit_price_cents) }}</div>
                    </div>
                    <div class="text-sm font-semibold">{{ formatMoney(item.line_total_cents) }}</div>
                  </div>

                  <div class="mt-3 flex items-center justify-between">
                    <div class="inline-flex items-center rounded-md bg-slate-50 ring-1 ring-inset ring-slate-200">
                      <button
                        type="button"
                        class="px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        :disabled="state.cartUpdating"
                        @click="updateQty(item.product_id, item.quantity - 1)"
                      >
                        -
                      </button>
                      <div class="min-w-10 px-3 py-1.5 text-center text-sm text-slate-800">{{ item.quantity }}</div>
                      <button
                        type="button"
                        class="px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-100"
                        :disabled="state.cartUpdating"
                        @click="updateQty(item.product_id, item.quantity + 1)"
                      >
                        +
                      </button>
                    </div>
                  </div>
                </div>

                <div class="pt-3">
                  <button
                    type="button"
                    class="inline-flex w-full items-center justify-center rounded-md bg-emerald-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2"
                    @click="checkout"
                  >
                    Checkout
                  </button>
                </div>
              </div>
            </div>
          </div>
        </aside>
      </div>
    </div>
  </div>
</template>
