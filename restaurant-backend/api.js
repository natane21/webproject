// ============================================================
//  Natane Restaurant — Frontend API Client
//  Connects every frontend feature to the PHP/MySQL backend
//  Base URL: http://localhost/restaurant-backend/api
// ============================================================

const API_BASE_URL = 'http://localhost/restaurant-backend/api';

// ─── Core fetch wrapper ──────────────────────────────────────
async function apiCall(endpoint, method = 'GET', data = null, auth = false) {
    const url     = `${API_BASE_URL}/${endpoint}`;
    const headers = {
        'Content-Type': 'application/json',
        'Accept':       'application/json'
    };

    if (auth) {
        const token = localStorage.getItem('natane_token');
        if (token) headers['Authorization'] = `Bearer ${token}`;
    }

    const options = { method, headers };
    if (data && ['POST', 'PUT', 'PATCH'].includes(method)) {
        options.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(url, options);
        const result   = await response.json();
        return result;
    } catch (err) {
        console.error('API Error:', err);
        return { success: false, message: 'Network error. Please check your connection.' };
    }
}

// ─── Token helpers ───────────────────────────────────────────
function saveAuth(token, user) {
    localStorage.setItem('natane_token', token);
    localStorage.setItem('natane_user',  JSON.stringify(user));
}

function clearAuth() {
    localStorage.removeItem('natane_token');
    localStorage.removeItem('natane_user');
}

function getUser() {
    try { return JSON.parse(localStorage.getItem('natane_user')); }
    catch { return null; }
}

function isLoggedIn() { return !!localStorage.getItem('natane_token'); }
function isAdmin()    { return getUser()?.role === 'admin'; }


// ============================================================
//  AUTH
// ============================================================

async function login(email, password) {
    const result = await apiCall('auth/login', 'POST', { email, password });
    if (result.success) saveAuth(result.data.token, result.data.user);
    return result;
}

async function register(name, email, password, phone = '') {
    const result = await apiCall('auth/register', 'POST', { name, email, password, phone });
    if (result.success) saveAuth(result.data.token, result.data.user);
    return result;
}

async function getCurrentUser() {
    const result = await apiCall('auth/me', 'GET', null, true);
    if (result.success) localStorage.setItem('natane_user', JSON.stringify(result.data));
    return result;
}

async function logout() {
    await apiCall('auth/logout', 'POST', null, true);
    clearAuth();
}


// ============================================================
//  MENU
// ============================================================

async function getMenu(category = null, search = null, limit = 100, offset = 0) {
    let endpoint = `menu?limit=${limit}&offset=${offset}`;
    if (category) endpoint += `&category=${encodeURIComponent(category)}`;
    if (search)   endpoint += `&search=${encodeURIComponent(search)}`;
    return await apiCall(endpoint);
}

async function getMenuItem(id)    { return await apiCall(`menu/${id}`); }

async function createMenuItem(data)   { return await apiCall('menu', 'POST', data, true); }
async function updateMenuItem(id, data) { return await apiCall(`menu/${id}`, 'PUT', data, true); }
async function deleteMenuItem(id)   { return await apiCall(`menu/${id}`, 'DELETE', null, true); }


// ============================================================
//  CATEGORIES
// ============================================================

async function getCategories()          { return await apiCall('categories'); }
async function createCategory(data)     { return await apiCall('categories', 'POST', data, true); }
async function updateCategory(id, data) { return await apiCall(`categories/${id}`, 'PUT', data, true); }
async function deleteCategory(id)       { return await apiCall(`categories/${id}`, 'DELETE', null, true); }


// ============================================================
//  RESERVATIONS
// ============================================================

async function createReservation(data) {
    const token = localStorage.getItem('natane_token');
    return await apiCall('reservations', 'POST', data, !!token);
}

async function getReservations(limit = 50, offset = 0, status = null, date = null) {
    let ep = `reservations?limit=${limit}&offset=${offset}`;
    if (status) ep += `&status=${encodeURIComponent(status)}`;
    if (date)   ep += `&date=${encodeURIComponent(date)}`;
    return await apiCall(ep, 'GET', null, true);
}

async function updateReservation(id, data) { return await apiCall(`reservations/${id}`, 'PUT', data, true); }
async function cancelReservation(id)       { return await apiCall(`reservations/${id}`, 'DELETE', null, true); }


// ============================================================
//  ORDERS
// ============================================================

async function placeOrder(data)        { return await apiCall('orders', 'POST', data, true); }
async function getOrders(limit = 20, offset = 0, status = null) {
    let ep = `orders?limit=${limit}&offset=${offset}`;
    if (status) ep += `&status=${encodeURIComponent(status)}`;
    return await apiCall(ep, 'GET', null, true);
}
async function getOrder(id)            { return await apiCall(`orders/${id}`, 'GET', null, true); }
async function updateOrderStatus(id, status, paymentStatus = null) {
    return await apiCall(`orders/${id}`, 'PUT', { status, payment_status: paymentStatus }, true);
}


// ============================================================
//  CONTACT
// ============================================================

async function sendContactMessage(data) { return await apiCall('contact', 'POST', data); }
async function getMessages(limit = 20, offset = 0, read = null) {
    let ep = `contact?limit=${limit}&offset=${offset}`;
    if (read !== null) ep += `&read=${read ? 1 : 0}`;
    return await apiCall(ep, 'GET', null, true);
}
async function markMessageRead(id) { return await apiCall(`contact/${id}`, 'PUT', null, true); }
async function deleteMessage(id)   { return await apiCall(`contact/${id}`, 'DELETE', null, true); }


// ============================================================
//  GALLERY
// ============================================================

async function getGallery(category = null) {
    let ep = 'gallery';
    if (category) ep += `?category=${encodeURIComponent(category)}`;
    return await apiCall(ep);
}
async function createGalleryItem(data)     { return await apiCall('gallery', 'POST', data, true); }
async function updateGalleryItem(id, data) { return await apiCall(`gallery/${id}`, 'PUT', data, true); }
async function deleteGalleryItem(id)       { return await apiCall(`gallery/${id}`, 'DELETE', null, true); }


// ============================================================
//  TESTIMONIALS
// ============================================================

async function getTestimonials()            { return await apiCall('testimonials'); }
async function createTestimonial(data)      { return await apiCall('testimonials', 'POST', data, true); }
async function updateTestimonial(id, data)  { return await apiCall(`testimonials/${id}`, 'PUT', data, true); }
async function deleteTestimonial(id)        { return await apiCall(`testimonials/${id}`, 'DELETE', null, true); }


// ============================================================
//  BLOG
// ============================================================

async function getBlogPosts(limit = 10, offset = 0, category = null) {
    let ep = `blog?limit=${limit}&offset=${offset}`;
    if (category) ep += `&category=${encodeURIComponent(category)}`;
    return await apiCall(ep);
}
async function getBlogPost(slug)         { return await apiCall(`blog/${slug}`); }
async function createBlogPost(data)      { return await apiCall('blog', 'POST', data, true); }
async function updateBlogPost(id, data)  { return await apiCall(`blog/${id}`, 'PUT', data, true); }
async function deleteBlogPost(id)        { return await apiCall(`blog/${id}`, 'DELETE', null, true); }


// ============================================================
//  NEWSLETTER
// ============================================================

async function subscribeNewsletter(email)   { return await apiCall('newsletter', 'POST', { email }); }
async function unsubscribeNewsletter(email) { return await apiCall(`newsletter/${encodeURIComponent(email)}`, 'DELETE'); }
async function getSubscribers(limit = 50, offset = 0) {
    return await apiCall(`newsletter?limit=${limit}&offset=${offset}`, 'GET', null, true);
}


// ============================================================
//  CHEFS
// ============================================================

async function getChefs()             { return await apiCall('chefs'); }
async function createChef(data)       { return await apiCall('chefs', 'POST', data, true); }
async function updateChef(id, data)   { return await apiCall(`chefs/${id}`, 'PUT', data, true); }
async function deleteChef(id)         { return await apiCall(`chefs/${id}`, 'DELETE', null, true); }


// ============================================================
//  IMAGE UPLOAD
// ============================================================

async function uploadImage(file, folder = 'menu') {
    const token = localStorage.getItem('natane_token');
    const formData = new FormData();
    formData.append('file', file);
    formData.append('folder', folder);

    try {
        const response = await fetch(`${API_BASE_URL}/upload`, {
            method:  'POST',
            headers: { 'Authorization': `Bearer ${token}` },
            body:    formData
        });
        return await response.json();
    } catch (err) {
        return { success: false, message: 'Upload failed.' };
    }
}


// ============================================================
//  DOM INIT — wire backend to every frontend section
// ============================================================

document.addEventListener('DOMContentLoaded', function () {
    loadMenuItems();
    loadTestimonials();
    loadGallery();
    loadBlogPosts();
    loadCategories();
    wireReservationForm();
    wireContactForm();
    wireNewsletterForm();
    wireSearchOverlay();
});


// ── Menu ─────────────────────────────────────────────────────
async function loadMenuItems(category = null, search = null) {
    const grid = document.getElementById('mgrid');
    if (!grid) return;

    grid.innerHTML = '<div class="text-center py-5 w-100"><i class="fas fa-spinner fa-spin fa-2x" style="color:var(--primary)"></i></div>';

    const result = await getMenu(category, search);
    if (!result.success) {
        grid.innerHTML = '<p class="text-center text-muted py-4">Unable to load menu. Please try again.</p>';
        return;
    }

    const items = result.data.items || result.data;
    if (!items.length) {
        grid.innerHTML = '<p class="text-center text-muted py-4">No items found.</p>';
        return;
    }

    grid.innerHTML = '';
    items.forEach((item, i) => {
        const tags = Array.isArray(item.tags) ? item.tags : (item.tags || '').split(',').filter(Boolean);
        const col  = document.createElement('div');
        col.className = 'col-sm-6 col-lg-4 mwrap';
        col.setAttribute('data-c', item.category_slug || item.category);
        col.setAttribute('data-aos', 'fade-up');
        col.setAttribute('data-aos-delay', (i * 80) % 240);

        const badge = item.is_bestseller
            ? '<div class="mbdg"><i class="fas fa-star"></i> Best Seller</div>'
            : (item.is_new ? '<div class="mbdg new"><i class="fas fa-star"></i> New</div>' : '');

        col.innerHTML = `
          <div class="mcard"
            data-img="${item.image_url || 'img/menu/default.jpg'}"
            data-title="${item.title}"
            data-cat="${item.category}"
            data-price="${item.price} ETB"
            data-old="${item.old_price ? item.old_price + ' ETB' : ''}"
            data-rating="${item.rating || 4.5}"
            data-reviews="${item.reviews_count || 0}"
            data-cal="${item.calories || 0}"
            data-time="${item.prep_time || 15}"
            data-desc="${(item.description || '').replace(/"/g, '&quot;')}"
            data-tags="${tags.join(',')}"
            data-menu-id="${item.id}">
            <div class="mimg">
              <img src="${item.image_url || 'img/menu/default.jpg'}" alt="${item.title}" loading="lazy"/>
              ${badge}
              <div class="mhrt"><i class="far fa-heart"></i></div>
            </div>
            <div class="mbody">
              <div class="mcat">${item.category}</div>
              <div class="mtit">${item.title}</div>
              <div class="mdesc">${(item.description || '').substring(0, 60)}${item.description && item.description.length > 60 ? '...' : ''}</div>
              <div class="mfoot">
                <div>
                  <div class="mprice">${item.price} ETB ${item.old_price ? '<small>' + item.old_price + ' ETB</small>' : ''}</div>
                  <div class="mstars"><i class="fas fa-star"></i> <span style="color:#bbb;font-size:.7rem;">(${item.reviews_count || 0})</span></div>
                </div>
                <button class="madd" title="View Details"><i class="fas fa-plus"></i></button>
              </div>
            </div>
          </div>`;
        grid.appendChild(col);
    });

    // Re-attach card handlers from main.js
    if (typeof initializeCardHandlers === 'function') initializeCardHandlers();
    if (typeof AOS !== 'undefined') AOS.refresh();
}

// ── Categories ───────────────────────────────────────────────
async function loadCategories() {
    const result = await getCategories();
    if (!result.success) return;
    const cats = result.data;

    // Filter buttons
    const filtContainer = document.querySelector('.filtbtn-container');
    if (filtContainer) {
        filtContainer.innerHTML = '<button class="filtbtn active" data-f="all">All</button>'
            + cats.map(c => `<button class="filtbtn" data-f="${c.slug}">${c.name}</button>`).join('');
        filtContainer.querySelectorAll('.filtbtn').forEach(btn => {
            btn.addEventListener('click', () => filterMenu(btn.getAttribute('data-f')));
        });
    }
}

// ── Testimonials ─────────────────────────────────────────────
async function loadTestimonials() {
    const result = await getTestimonials();
    if (!result.success) return;

    const wrapper = document.querySelector('.tesSwiper .swiper-wrapper');
    if (!wrapper) return;

    wrapper.innerHTML = result.data.map(t => {
        const stars = '★'.repeat(t.rating || 5) + '☆'.repeat(5 - (t.rating || 5));
        return `
          <div class="swiper-slide">
            <div class="tescard">
              <div class="tesq">"</div>
              <div class="tess">${stars}</div>
              <p class="testxt">${t.content}</p>
              <div class="tesauth">
                <img src="${t.customer_image || 'img/testimonial/default.jpg'}" alt="${t.customer_name}"/>
                <div>
                  <div class="tesnm">${t.customer_name}</div>
                  <div class="tesrl">${t.customer_role || 'Customer'}</div>
                </div>
              </div>
            </div>
          </div>`;
    }).join('');

    if (window.swiperInstance) window.swiperInstance.update();
}

// ── Gallery ──────────────────────────────────────────────────
async function loadGallery() {
    const result = await getGallery();
    if (!result.success) return;

    const ggrid = document.querySelector('.ggrid');
    if (!ggrid) return;

    ggrid.innerHTML = result.data.map((item, i) => `
      <div class="gitem" data-gi="${i}"
           data-gimg="${item.image_url}"
           data-gtitle="${item.title}"
           data-gdesc="${(item.description || '').replace(/"/g, '&quot;')}">
        <img src="${item.image_url}" alt="${item.title}" loading="lazy"/>
        <div class="gover"><span><i class="fas fa-expand-alt"></i> ${item.title}</span></div>
      </div>`).join('');

    if (typeof initializeGalleryHandlers === 'function') initializeGalleryHandlers();
}

// ── Blog ─────────────────────────────────────────────────────
async function loadBlogPosts() {
    const container = document.getElementById('blogGrid');
    if (!container) return;

    const result = await getBlogPosts(3);
    if (!result.success) return;

    container.innerHTML = '';
    result.data.posts.forEach((post, i) => {
        const d   = new Date(post.published_at || post.created_at);
        const day = d.getDate();
        const mon = d.toLocaleString('default', { month: 'short' });
        const col = document.createElement('div');
        col.className = 'col-md-6 col-lg-4';
        col.setAttribute('data-aos', 'fade-up');
        col.setAttribute('data-aos-delay', i * 80);
        col.innerHTML = `
          <div class="blcard">
            <div class="blimg">
              <img src="${post.image_url || 'img/blog/default.jpg'}" alt="${post.title}" loading="lazy"/>
              <div class="bldatebdg"><span class="bd">${day}</span><span class="bm">${mon}</span></div>
            </div>
            <div class="blbody">
              <div class="bltag">${post.category || 'General'}</div>
              <div class="bltit"><a href="#">${post.title}</a></div>
              <div class="blmeta">
                <span><i class="fas fa-user"></i> ${post.author || 'Admin'}</span>
                <span><i class="fas fa-comment"></i> ${post.comments_count || 0} Comments</span>
              </div>
              <a href="#" class="blmore">Read More <i class="fas fa-arrow-right"></i></a>
            </div>
          </div>`;
        container.appendChild(col);
    });
    if (typeof AOS !== 'undefined') AOS.refresh();
}


// ── Filter (synced with API) ─────────────────────────────────
function filterMenu(cat) {
    document.querySelectorAll('.filtbtn').forEach(b => b.classList.toggle('active', b.getAttribute('data-f') === cat));
    document.querySelectorAll('.catcard').forEach(c => c.classList.toggle('active', c.getAttribute('data-filter') === cat));
    loadMenuItems(cat === 'all' ? null : cat);
}


// ── Reservation form ─────────────────────────────────────────
function wireReservationForm() {
    const btn = document.getElementById('resBtn');
    if (!btn) return;

    // Add IDs to inputs if they don't have them already
    const section = document.getElementById('reservation');
    if (section) {
        const inputs = section.querySelectorAll('input, select, textarea');
        const ids    = ['resName','resPhone','resEmail','resGuests','resDate','resTime','resRequests'];
        inputs.forEach((el, i) => { if (!el.id && ids[i]) el.id = ids[i]; });
    }

    btn.addEventListener('click', async function () {
        btn.innerHTML  = '<i class="fas fa-spinner fa-spin"></i> Booking...';
        btn.disabled   = true;

        const result = await createReservation({
            guest_name:        document.getElementById('resName')?.value?.trim()     || '',
            phone:             document.getElementById('resPhone')?.value?.trim()    || '',
            email:             document.getElementById('resEmail')?.value?.trim()    || '',
            guests:            parseInt(document.getElementById('resGuests')?.value) || 2,
            reservation_date:  document.getElementById('resDate')?.value            || '',
            reservation_time:  document.getElementById('resTime')?.value            || '',
            special_requests:  document.getElementById('resRequests')?.value?.trim()|| ''
        });

        btn.innerHTML = '<i class="fas fa-calendar-check"></i> Confirm Reservation';
        btn.disabled  = false;

        if (result.success) {
            const ok = document.getElementById('resOk');
            if (ok) { ok.style.display = 'block'; ok.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
        } else {
            alert(result.message || 'Failed to create reservation. Please try again.');
        }
    });
}


// ── Contact form ─────────────────────────────────────────────
function wireContactForm() {
    const btn = document.getElementById('ctcBtn');
    if (!btn) return;

    const section = document.getElementById('contact-section');
    if (section) {
        const inputs = section.querySelectorAll('input, select, textarea');
        const ids    = ['ctcName','ctcEmail','ctcPhone','ctcSubject','ctcMessage'];
        inputs.forEach((el, i) => { if (!el.id && ids[i]) el.id = ids[i]; });
    }

    btn.addEventListener('click', async function () {
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        btn.disabled  = true;

        const result = await sendContactMessage({
            name:    document.getElementById('ctcName')?.value?.trim()    || '',
            email:   document.getElementById('ctcEmail')?.value?.trim()   || '',
            phone:   document.getElementById('ctcPhone')?.value?.trim()   || '',
            subject: document.getElementById('ctcSubject')?.value?.trim() || '',
            message: document.getElementById('ctcMessage')?.value?.trim() || ''
        });

        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Message';
        btn.disabled  = false;

        if (result.success) {
            const ok = document.getElementById('ctcOk');
            if (ok) { ok.style.display = 'block'; ok.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }
        } else {
            alert(result.message || 'Failed to send message. Please try again.');
        }
    });
}


// ── Newsletter form ──────────────────────────────────────────
function wireNewsletterForm() {
    const btn = document.getElementById('nlBtn');
    if (!btn) return;

    btn.addEventListener('click', async function () {
        const emailInput = document.getElementById('nlEmail');
        const email      = emailInput?.value?.trim();

        if (!email || !email.includes('@')) {
            emailInput?.focus();
            return;
        }

        btn.textContent = 'Subscribing...';
        btn.disabled    = true;

        const result = await subscribeNewsletter(email);

        if (result.success) {
            btn.textContent     = '✓ Subscribed!';
            btn.style.background = '#4ade80';
            btn.style.color      = '#222';
            if (emailInput) emailInput.value = '';
        } else {
            btn.textContent = result.message || 'Try again';
        }

        setTimeout(() => {
            btn.textContent     = 'Subscribe';
            btn.style.background = '';
            btn.style.color      = '';
            btn.disabled         = false;
        }, 3000);
    });
}


// ── Search overlay ───────────────────────────────────────────
function wireSearchOverlay() {
    const searchInput = document.getElementById('searchInput');
    if (!searchInput) return;

    let debounceTimer;
    searchInput.addEventListener('input', function () {
        clearTimeout(debounceTimer);
        const q = this.value.trim();
        if (q.length < 2) return;
        debounceTimer = setTimeout(async () => {
            const result = await getMenu(null, q);
            if (result.success) {
                const items = result.data.items || result.data;
                renderSearchResults(items, q);
            }
        }, 350);
    });
}

function renderSearchResults(items, query) {
    let resultsEl = document.getElementById('searchResults');
    if (!resultsEl) {
        resultsEl = document.createElement('div');
        resultsEl.id = 'searchResults';
        resultsEl.style.cssText = 'margin-top:12px;max-height:260px;overflow-y:auto;';
        document.querySelector('.sovinput')?.after(resultsEl);
    }
    if (!items.length) {
        resultsEl.innerHTML = `<p style="color:#aaa;padding:10px 0">No results for "${query}"</p>`;
        return;
    }
    resultsEl.innerHTML = items.slice(0, 6).map(item => `
      <div style="display:flex;align-items:center;gap:12px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.07);cursor:pointer"
           onclick="closeSearch();setTimeout(()=>filterMenu('${item.category_slug || 'all'}'),300)">
        <img src="${item.image_url || 'img/menu/default.jpg'}" style="width:44px;height:44px;object-fit:cover;border-radius:8px"/>
        <div>
          <div style="color:#fff;font-size:.9rem">${item.title}</div>
          <div style="color:var(--primary);font-size:.8rem">${item.price} ETB</div>
        </div>
      </div>`).join('');
}


// ── Expose everything globally ───────────────────────────────
window.api = {
    login, register, logout, getCurrentUser, isLoggedIn, isAdmin, getUser,
    getMenu, getMenuItem, createMenuItem, updateMenuItem, deleteMenuItem,
    getCategories, createCategory, updateCategory, deleteCategory,
    createReservation, getReservations, updateReservation, cancelReservation,
    placeOrder, getOrders, getOrder, updateOrderStatus,
    sendContactMessage, getMessages, markMessageRead, deleteMessage,
    getGallery, createGalleryItem, updateGalleryItem, deleteGalleryItem,
    getTestimonials, createTestimonial, updateTestimonial, deleteTestimonial,
    getBlogPosts, getBlogPost, createBlogPost, updateBlogPost, deleteBlogPost,
    subscribeNewsletter, unsubscribeNewsletter, getSubscribers,
    getChefs, createChef, updateChef, deleteChef,
    uploadImage,
    loadMenuItems, loadCategories, loadTestimonials, loadGallery, loadBlogPosts,
    filterMenu
};
