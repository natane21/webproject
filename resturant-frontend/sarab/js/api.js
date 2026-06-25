// API Configuration
const API_BASE_URL = 'http://localhost/restaurant-backend/api';

// Helper function for API calls
async function apiCall(endpoint, method = 'GET', data = null, auth = false) {
    const url = `${API_BASE_URL}/${endpoint}`;
    const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
    };
    
    if (auth) {
        const token = localStorage.getItem('token');
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
        }
    }
    
    const options = {
        method: method,
        headers: headers,
        credentials: 'same-origin'
    };
    
    if (data && (method === 'POST' || method === 'PUT')) {
        options.body = JSON.stringify(data);
    }
    
    try {
        const response = await fetch(url, options);
        const result = await response.json();
        return result;
    } catch (error) {
        console.error('API Error:', error);
        return { success: false, message: 'Network error occurred' };
    }
}

// ============= AUTH API =============

async function login(email, password) {
    const result = await apiCall('auth/login', 'POST', { email, password });
    if (result.success && result.data.token) {
        localStorage.setItem('token', result.data.token);
        localStorage.setItem('user', JSON.stringify(result.data.user));
    }
    return result;
}

async function register(name, email, password, phone = '') {
    return await apiCall('auth/register', 'POST', { name, email, password, phone });
}

async function getCurrentUser() {
    const result = await apiCall('auth/me', 'GET', null, true);
    if (result.success) {
        localStorage.setItem('user', JSON.stringify(result.data));
    }
    return result;
}

function logout() {
    localStorage.removeItem('token');
    localStorage.removeItem('user');
}

// ============= MENU API =============

async function getMenu(category = null, search = null, limit = 100, offset = 0) {
    let endpoint = `menu?limit=${limit}&offset=${offset}`;
    if (category) endpoint += `&category=${encodeURIComponent(category)}`;
    if (search) endpoint += `&search=${encodeURIComponent(search)}`;
    return await apiCall(endpoint);
}

async function getMenuItem(id) {
    return await apiCall(`menu/${id}`);
}

async function getCategories() {
    return await apiCall('categories');
}

// ============= RESERVATION API =============

async function createReservation(data) {
    return await apiCall('reservations', 'POST', data);
}

async function getReservations(limit = 50, offset = 0, status = null) {
    let endpoint = `reservations?limit=${limit}&offset=${offset}`;
    if (status) endpoint += `&status=${encodeURIComponent(status)}`;
    return await apiCall(endpoint, 'GET', null, true);
}

// ============= CONTACT API =============

async function sendContactMessage(data) {
    return await apiCall('contact', 'POST', data);
}

// ============= GALLERY API =============

async function getGallery() {
    return await apiCall('gallery');
}

// ============= TESTIMONIALS API =============

async function getTestimonials() {
    return await apiCall('testimonials');
}

// ============= BLOG API =============

async function getBlogPosts(limit = 10, offset = 0) {
    return await apiCall(`blog?limit=${limit}&offset=${offset}`);
}

async function getBlogPost(slug) {
    return await apiCall(`blog/${slug}`);
}

// ============= UPDATED MAIN.JS WITH API =============

// Replace the existing main.js with this enhanced version

document.addEventListener('DOMContentLoaded', function() {
    // Initialize AOS
    AOS.init({
        duration: 680,
        once: true,
        offset: 55
    });
    
    // Load menu from API
    loadMenuItems();
    
    // Load categories
    loadCategories();
    
    // Load testimonials
    loadTestimonials();
    
    // Load gallery
    loadGallery();
    
    // Load blog posts
    loadBlogPosts();
    
    // ... rest of the existing code
});

// Load menu items from API
async function loadMenuItems(category = null) {
    try {
        const result = await getMenu(category);
        if (result.success) {
            renderMenuItems(result.data);
        } else {
            console.error('Failed to load menu:', result.message);
        }
    } catch (error) {
        console.error('Error loading menu:', error);
    }
}

function renderMenuItems(items) {
    const grid = document.getElementById('mgrid');
    if (!grid) return;
    
    grid.innerHTML = '';
    
    items.forEach((item, index) => {
        const col = document.createElement('div');
        col.className = `col-sm-6 col-lg-4 mwrap`;
        col.setAttribute('data-c', item.category);
        col.setAttribute('data-aos', 'fade-up');
        col.setAttribute('data-aos-delay', (index * 80) % 240);
        
        col.innerHTML = `
            <div class="mcard"
                data-img="${item.image_url || 'img/menu/default.jpg'}"
                data-title="${item.title}"
                data-cat="${item.category}"
                data-price="${item.price}ET"
                data-old="${item.old_price ? item.old_price + 'ET' : ''}"
                data-rating="${item.rating || 4.5}"
                data-reviews="${item.reviews_count || 0}"
                data-cal="${item.calories || 0}"
                data-time="${item.prep_time || 15}"
                data-desc="${item.description || ''}"
                data-tags="${item.tags || ''}">
                <div class="mimg">
                    <img src="${item.image_url || 'img/menu/default.jpg'}" alt="${item.title}"/>
                    ${item.is_new ? '<div class="mbdg new"><i class="fas fa-star"></i> New</div>' : ''}
                    ${item.is_bestseller ? '<div class="mbdg"><i class="fas fa-star"></i> Best Seller</div>' : ''}
                    <div class="mhrt"><i class="far fa-heart"></i></div>
                </div>
                <div class="mbody">
                    <div class="mcat">${item.category}</div>
                    <div class="mtit">${item.title}</div>
                    <div class="mdesc">${item.description ? item.description.substring(0, 60) + '...' : ''}</div>
                    <div class="mfoot">
                        <div>
                            <div class="mprice">${item.price}ET ${item.old_price ? '<small>' + item.old_price + 'ET</small>' : ''}</div>
                            <div class="mstars"><i class="fas fa-star"></i> <span style="color:#bbb;font-size:.7rem;">(${item.reviews_count || 0})</span></div>
                        </div>
                        <button class="madd" title="View Details"><i class="fas fa-plus"></i></button>
                    </div>
                </div>
            </div>
        `;
        
        grid.appendChild(col);
    });
    
    // Re-initialize card click handlers
    initializeCardHandlers();
}

// Load categories
async function loadCategories() {
    try {
        const result = await getCategories();
        if (result.success) {
            renderCategoryButtons(result.data);
        }
    } catch (error) {
        console.error('Error loading categories:', error);
    }
}

function renderCategoryButtons(categories) {
    const container = document.querySelector('.filtbtn-container');
    if (!container) return;
    
    // Keep the "All" button
    let html = `<button class="filtbtn active" data-f="all">All</button>`;
    
    categories.forEach(cat => {
        html += `<button class="filtbtn" data-f="${cat.category}">${cat.category}</button>`;
    });
    
    container.innerHTML = html;
    
    // Re-attach filter button events
    document.querySelectorAll('.filtbtn').forEach(btn => {
        btn.addEventListener('click', function() {
            filterMenu(this.getAttribute('data-f'));
        });
    });
}

// Load testimonials
async function loadTestimonials() {
    try {
        const result = await getTestimonials();
        if (result.success) {
            renderTestimonials(result.data);
        }
    } catch (error) {
        console.error('Error loading testimonials:', error);
    }
}

function renderTestimonials(testimonials) {
    const swiperWrapper = document.querySelector('.tesSwiper .swiper-wrapper');
    if (!swiperWrapper) return;
    
    swiperWrapper.innerHTML = '';
    
    testimonials.forEach(testimonial => {
        const slide = document.createElement('div');
        slide.className = 'swiper-slide';
        
        const starsHtml = '★'.repeat(testimonial.rating || 5) + '☆'.repeat(5 - (testimonial.rating || 5));
        
        slide.innerHTML = `
            <div class="tescard">
                <div class="tesq">"</div>
                <div class="tess">${starsHtml}</div>
                <p class="testxt">${testimonial.content}</p>
                <div class="tesauth">
                    <img src="${testimonial.customer_image || 'img/testimonial/default.jpg'}" alt="${testimonial.customer_name}"/>
                    <div>
                        <div class="tesnm">${testimonial.customer_name}</div>
                        <div class="tesrl">${testimonial.customer_role || 'Customer'}</div>
                    </div>
                </div>
            </div>
        `;
        
        swiperWrapper.appendChild(slide);
    });
    
    // Reinitialize Swiper if needed
    if (window.swiperInstance) {
        window.swiperInstance.update();
    }
}

// Load gallery
async function loadGallery() {
    try {
        const result = await getGallery();
        if (result.success) {
            renderGallery(result.data);
        }
    } catch (error) {
        console.error('Error loading gallery:', error);
    }
}

function renderGallery(items) {
    const grid = document.querySelector('.ggrid');
    if (!grid) return;
    
    grid.innerHTML = '';
    
    items.forEach((item, index) => {
        const div = document.createElement('div');
        div.className = 'gitem';
        div.setAttribute('data-gi', index);
        div.setAttribute('data-gimg', item.image_url);
        div.setAttribute('data-gtitle', item.title);
        div.setAttribute('data-gdesc', item.description || '');
        
        div.innerHTML = `
            <img src="${item.image_url}" alt="${item.title}"/>
            <div class="gover"><span><i class="fas fa-expand-alt"></i> ${item.title}</span></div>
        `;
        
        grid.appendChild(div);
    });
    
    // Re-initialize gallery click handlers
    initializeGalleryHandlers();
}

// Load blog posts
async function loadBlogPosts() {
    try {
        const result = await getBlogPosts(3);
        if (result.success) {
            renderBlogPosts(result.data);
        }
    } catch (error) {
        console.error('Error loading blog posts:', error);
    }
}

function renderBlogPosts(posts) {
    const container = document.getElementById('blogGrid');
    if (!container) return;
    
    container.innerHTML = '';
    
    posts.forEach((post, index) => {
        const date = new Date(post.created_at);
        const day = date.getDate();
        const month = date.toLocaleString('default', { month: 'short' });
        
        const col = document.createElement('div');
        col.className = 'col-md-6 col-lg-4';
        col.setAttribute('data-aos', 'fade-up');
        col.setAttribute('data-aos-delay', index * 80);
        
        col.innerHTML = `
            <div class="blcard">
                <div class="blimg">
                    <img src="${post.image_url || 'img/blog/default.jpg'}" alt="${post.title}"/>
                    <div class="bldatebdg"><span class="bd">${day}</span><span class="bm">${month}</span></div>
                </div>
                <div class="blbody">
                    <div class="bltag">${post.category || 'General'}</div>
                    <div class="bltit"><a href="#">${post.title}</a></div>
                    <div class="blmeta"><span><i class="fas fa-user"></i>${post.author || 'Admin'}</span><span><i class="fas fa-comment"></i>${post.comments_count || 0} Comments</span></div>
                    <a href="#" class="blmore">Read More <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        `;
        
        container.appendChild(col);
    });
}

// Initialize card click handlers
function initializeCardHandlers() {
    document.querySelectorAll('.mcard').forEach(function(card) {
        card.addEventListener('click', function() {
            openMenuPop(this);
        });
    });
    
    document.querySelectorAll('.madd').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            openMenuPop(this.closest('.mcard'));
        });
    });
    
    document.querySelectorAll('.mhrt').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var ico = this.querySelector('i');
            ico.classList.toggle('far');
            ico.classList.toggle('fas');
            this.style.color = ico.classList.contains('fas') ? 'var(--primary)' : '#ccc';
        });
    });
}

// Initialize gallery click handlers
function initializeGalleryHandlers() {
    window.galData = [];
    document.querySelectorAll('.gitem').forEach(function(item, index) {
        window.galData.push({
            img: item.getAttribute('data-gimg'),
            title: item.getAttribute('data-gtitle'),
            desc: item.getAttribute('data-gdesc')
        });
        item.addEventListener('click', function() {
            openGal(index);
        });
    });
}

// Update reservation form to use API
document.getElementById('resBtn').addEventListener('click', async function() {
    const btn = this;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Booking...';
    btn.disabled = true;
    
    const form = btn.closest('form') || btn.closest('.fcard');
    const inputs = form.querySelectorAll('input, select, textarea');
    
    const data = {};
    inputs.forEach(input => {
        if (input.id === 'resName') data.guest_name = input.value;
        else if (input.id === 'resPhone') data.phone = input.value;
        else if (input.id === 'resEmail') data.email = input.value;
        else if (input.id === 'resGuests') data.guests = parseInt(input.value) || 2;
        else if (input.id === 'resDate') data.reservation_date = input.value;
        else if (input.id === 'resTime') data.reservation_time = input.value;
        else if (input.id === 'resRequests') data.special_requests = input.value;
    });
    
    const result = await createReservation(data);
    
    btn.innerHTML = '<i class="fas fa-calendar-check"></i> Confirm Reservation';
    btn.disabled = false;
    
    if (result.success) {
        const ok = document.getElementById('resOk');
        ok.style.display = 'block';
        ok.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } else {
        alert(result.message || 'Failed to create reservation');
    }
});

// Update contact form to use API
document.getElementById('ctcBtn').addEventListener('click', async function() {
    const btn = this;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
    btn.disabled = true;
    
    const form = btn.closest('form') || btn.closest('.fcard');
    const inputs = form.querySelectorAll('input, select, textarea');
    
    const data = {};
    inputs.forEach(input => {
        if (input.id === 'ctcName') data.name = input.value;
        else if (input.id === 'ctcEmail') data.email = input.value;
        else if (input.id === 'ctcPhone') data.phone = input.value;
        else if (input.id === 'ctcSubject') data.subject = input.value;
        else if (input.id === 'ctcMessage') data.message = input.value;
    });
    
    const result = await sendContactMessage(data);
    
    btn.innerHTML = '<i class="fas fa-paper-plane"></i> Send Message';
    btn.disabled = false;
    
    if (result.success) {
        const ok = document.getElementById('ctcOk');
        ok.style.display = 'block';
        ok.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    } else {
        alert(result.message || 'Failed to send message');
    }
});

// Update newsletter subscription
document.getElementById('nlBtn').addEventListener('click', function() {
    const emailInput = document.getElementById('nlEmail');
    const email = emailInput.value;
    
    if (email && email.includes('@')) {
        // This would typically call an API endpoint for newsletter subscription
        const btn = this;
        btn.textContent = '✓ Subscribed!';
        btn.style.background = '#4ade80';
        btn.style.color = '#222';
        emailInput.value = '';
        setTimeout(function() {
            btn.textContent = 'Subscribe';
            btn.style.background = '';
            btn.style.color = '';
        }, 3000);
    }
});

// Update filter function to use API
function filterMenu(cat) {
    // Update filter buttons
    document.querySelectorAll('.filtbtn').forEach(function(b) {
        b.classList.toggle('active', b.getAttribute('data-f') === cat);
    });
    
    // Update category cards
    document.querySelectorAll('.catcard').forEach(function(c) {
        c.classList.toggle('active', c.getAttribute('data-filter') === cat);
    });
    
    // Load menu items for selected category
    if (cat === 'all') {
        loadMenuItems();
    } else {
        loadMenuItems(cat);
    }
}

// Initialize category card click
document.querySelectorAll('.catcard').forEach(function(card) {
    card.addEventListener('click', function() {
        var f = this.getAttribute('data-filter');
        window.scrollTo({
            top: document.getElementById('menu').offsetTop - 80,
            behavior: 'smooth'
        });
        setTimeout(function() {
            filterMenu(f);
        }, 480);
    });
});

// Export API functions for use in other scripts
window.api = {
    login,
    register,
    logout,
    getCurrentUser,
    getMenu,
    getMenuItem,
    getCategories,
    createReservation,
    getReservations,
    sendContactMessage,
    getGallery,
    getTestimonials,
    getBlogPosts,
    getBlogPost
};