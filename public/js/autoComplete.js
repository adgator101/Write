const searchInput = document.getElementById('search-input');
const searchBtn = document.getElementById('search-btn');
const blogFeed = document.getElementById('blog-feed');
const searchResults = document.getElementById('autocomplete-results');

let currentPage = 1;
let autocompleteTimeout;
const loadMoreBtn = document.getElementById('load-more-btn');
const loadMoreContainer = document.getElementById('load-more-container');

// Autocomplete functionality
if (searchInput && searchResults) {
    searchInput.addEventListener('input', (e) => {
        clearTimeout(autocompleteTimeout);
        const query = e.target.value.trim();
        
        if (query.length < 2) {
            searchResults.style.display = 'none';
            return;
        }
        
        autocompleteTimeout = setTimeout(() => {
            fetch(`/api/blogs/search?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.blogs && data.blogs.length > 0) {
                        renderAutocomplete(data.blogs);
                    } else {
                        searchResults.innerHTML = '<div class="autocomplete-item autocomplete-empty">No results found</div>';
                        searchResults.style.display = 'block';
                    }
                })
                .catch(err => console.error('Autocomplete error:', err));
        }, 300); // Debounced search after 300ms
    });
    
    // Close autocomplete when clicked outside
    document.addEventListener('click', (e) => {
        if (!searchInput.contains(e.target) && !searchResults.contains(e.target)) {
            searchResults.style.display = 'none';
        }
    });
}

function renderAutocomplete(blogs) {
    const html = blogs.slice(0, 5).map(blog => `
        <a href="/blogs/${blog.slug || blog.id}" class="autocomplete-item">
                <img
                    class="autocomplete-image"
                    src="${escapeHtml(blog.thumbnail_url)}"
                    alt="${escapeHtml(blog.title)}"
                    width="40"
                    height="40"
                />            
                <div class="autocomplete-content">
                <div class="autocomplete-title">${escapeHtml(blog.title)}</div>
                <div class="autocomplete-meta">
                    <span>${escapeHtml(blog.author_name || 'Anonymous')}</span>
                    <span>•</span>
                    <span>${formatDate(blog.created_at)}</span>
                </div>
            </div>
        </a>
    `).join('');
    
    searchResults.innerHTML = html;
    searchResults.style.display = 'block';
}

// Search functionality
if (searchInput) {
    searchInput.addEventListener('keypress', (e) => {
        if (e.key === 'Enter') {
            searchResults.style.display = 'none';
            performSearch();
        }
    });
}

function performSearch() {
    const query = searchInput.value.trim();
    if (!query) return;
    
    fetch(`/api/blogs/search?q=${encodeURIComponent(query)}`)
        .then(response => response.json())
        .then(data => {
            if (data.blogs && blogFeed) {
                renderBlogs(data.blogs, true);
                if (loadMoreContainer) {
                    loadMoreContainer.style.display = 'none';
                }
                searchResults.style.display = 'none';
                
                // Smooth scroll to results
                blogFeed.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        })
        .catch(err => console.error('Search error:', err));
}

// Load more functionality
if (loadMoreBtn) {
    loadMoreBtn.addEventListener('click', () => {
        currentPage++;
        loadMoreBtn.disabled = true;
        loadMoreBtn.innerHTML = '<span>Loading...</span>';
        
        fetch(`/api/blogs?page=${currentPage}`)
            .then(response => response.json())
            .then(data => {
                if (data.blogs && data.blogs.length > 0) {
                    renderBlogs(data.blogs, false);
                }
                if (!data.hasMore) {
                    loadMoreContainer.style.display = 'none';
                } else {
                    loadMoreBtn.disabled = false;
                    loadMoreBtn.innerHTML = '<span>Load More</span><svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>';
                }
            })
            .catch(err => {
                console.error('Load more error:', err);
                loadMoreBtn.disabled = false;
                loadMoreBtn.innerHTML = '<span>Load More</span><svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>';
            });
    });
}

function renderBlogs(blogs, replace = false) {
    if (!blogFeed) return;
    
    const html = blogs.map(blog => {
        const excerpt = blog.excerpt || blog.content.substring(0, 150);
        return `
        <article class="blog-card-modern">
            ${blog.thumbnail_url 
                ? `<div class="blog-card-image-modern" style="background-image: url('${escapeHtml(blog.thumbnail_url)}')"></div>`
                : `<div class="blog-card-image-modern blog-card-placeholder">
                    <span class="placeholder-letter">${escapeHtml(blog.title.charAt(0).toUpperCase())}</span>
                   </div>`
            }
            <div class="blog-card-body-modern">
                <div class="blog-card-meta-modern">
                    <div class="blog-card-author-modern">
                        <span class="author-avatar-modern">${escapeHtml((blog.author_name || 'A').charAt(0).toUpperCase())}</span>
                        <span>${escapeHtml(blog.author_name || 'Anonymous')}</span>
                    </div>
                    <span class="blog-card-date">${formatDate(blog.created_at)}</span>
                </div>
                <h3 class="blog-card-title-modern">
                    <a href="/blogs/${blog.id}">${escapeHtml(blog.title)}</a>
                </h3>
                <p class="blog-card-excerpt-modern">${escapeHtml(excerpt)}${excerpt.length >= 150 ? '...' : ''}</p>
                <a href="/blogs/${blog.id}" class="blog-card-read-more">
                    Read Article
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
            </div>
        </article>
    `}).join('');
    
    if (replace) {
        blogFeed.innerHTML = html;
    } else {
        blogFeed.insertAdjacentHTML('beforeend', html);
    }
}

// Function to escape HTML to prevent XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateStr) {
    const date = new Date(dateStr);
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
}
