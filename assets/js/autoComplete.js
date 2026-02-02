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
            fetch(`${window.BASE_URL}/api/blogs/search?q=${encodeURIComponent(query)}`)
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
        <a href="${window.BASE_URL}/blogs/${blog.slug || blog.id}" class="autocomplete-item">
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
    
    fetch(`${window.BASE_URL}/api/blogs/search?q=${encodeURIComponent(query)}`)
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
        
        fetch(`${window.BASE_URL}/api/blogs?page=${currentPage}`)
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
        // Handle excerpt: use provided excerpt or strip tags from content and slice
        let excerpt = blog.excerpt;
        if (!excerpt && blog.content) {
            // Simple tag stripping
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = blog.content;
            excerpt = tempDiv.textContent || tempDiv.innerText || '';
            excerpt = excerpt.substring(0, 150) + '...';
        }

        const authorName = blog.author_name || 'Unknown Author';
        const formattedDate = formatDate(blog.created_at);
        const readTime = blog.read_time ? blog.read_time : '5 min';
        
        // Determine link (slug preferred over ID)
        const blogLink = `${window.BASE_URL}/blogs/${blog.slug || blog.id}`;

        // Initial Saved State
        const isSaved = blog.is_saved ? 'saved' : '';
        const savedSlug = blog.slug || blog.id;

        return `
        <article class="article-card">
            <div class="article-content">
                <div class="article-meta-top">
                    <div class="author-info">
                         <span class="author-name">${escapeHtml(authorName)}</span>
                    </div>
                    <span class="meta-dot">·</span>
                    <span class="article-date">${formattedDate}</span>
                    <span class="meta-dot">·</span>
                    <span class="read-time">${escapeHtml(readTime)} read</span>
                </div>
                
                <a href="${blogLink}" class="article-link">
                    <h2 class="article-title">${escapeHtml(blog.title)}</h2>
                    <p class="article-excerpt">
                        ${escapeHtml(excerpt)}
                    </p>
                </a>

                <div class="article-footer">
                    <div class="article-tags">
                        <span class="tag-pill">${escapeHtml(blog.category || 'General')}</span>
                    </div>
                    <div class="article-actions">
                        <button class="action-btn save-btn ${isSaved}" aria-label="Save" data-blog-slug="${savedSlug}" onclick="toggleSave(this)">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                                <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            
            ${blog.thumbnail_url ? `
            <div class="article-thumbnail">
                <a href="${window.BASE_URL}/blogs/${blog.id}">
                    <img src="${escapeHtml(blog.thumbnail_url)}" alt="${escapeHtml(blog.title)}" loading="lazy">
                </a>
            </div>
            ` : ''}
        </article>
        `;
    }).join('');
    
    if (replace) {
        blogFeed.innerHTML = html;
    } else {
        blogFeed.insertAdjacentHTML('beforeend', html);
    }
}

// Function to escape HTML to prevent XSS
function escapeHtml(text) {
    if (!text) return '';
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function formatDate(dateStr) {
    const date = new Date(dateStr);
    // Matching Twig 'M j' format (e.g., Feb 1)
    return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
}

// Advanced Search Form Handler
const advancedSearchForm = document.getElementById('advanced-search-form');
const resetFiltersBtn = document.getElementById('reset-filters-btn');

if (advancedSearchForm) {
    advancedSearchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const formData = new FormData(advancedSearchForm);
        const params = new URLSearchParams();
        
        for (const [key, value] of formData.entries()) {
            if (value.trim() !== '') {
                params.append(key, value.trim());
            }
        }
        
        const queryString = params.toString();
        if (!queryString) {
            // Empty search = Reset
            window.location.href = `${window.BASE_URL}/?feed=for_you`;
            return;
        }
        
        fetch(`${window.BASE_URL}/api/blogs/search?${queryString}`)
            .then(response => response.json())
            .then(data => {
                if (data.blogs && blogFeed) {
                    renderBlogs(data.blogs, true);
                    if (loadMoreContainer) {
                        loadMoreContainer.style.display = 'none';
                    }
                    
                    // Scroll to results
                    document.querySelector('.feed-tabs')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            })
            .catch(err => console.error('Advanced search error:', err));
    });
}

if (resetFiltersBtn) {
    resetFiltersBtn.addEventListener('click', () => {
        advancedSearchForm.reset();
        // Reload the page to show all blogs
        window.location.href = `${window.BASE_URL}/`;
    });
}

// Author Autocomplete
const authorInput = document.getElementById('filter-author');
const authorResults = document.getElementById('author-autocomplete-results');
let authorAutocompleteTimeout;

if (authorInput && authorResults) {
    authorInput.addEventListener('input', (e) => {
        clearTimeout(authorAutocompleteTimeout);
        const query = e.target.value.trim();
        
        if (query.length < 2) {
            authorResults.style.display = 'none';
            return;
        }
        
        authorAutocompleteTimeout = setTimeout(() => {
            // Using the general search API to find authors (based on implementation details)
            // Ideally should check if `apiSearch` searches users too. based on `Blog.php` -> searchBlogs it does search user.username
            fetch(`${window.BASE_URL}/api/blogs/search?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.blogs && data.blogs.length > 0) {
                        // Extract unique authors
                        const authors = new Map();
                        data.blogs.forEach(blog => {
                            if (blog.author_name && !authors.has(blog.author_name)) {
                                authors.set(blog.author_name, blog);
                            }
                        });
                        
                        renderAuthorAutocomplete(Array.from(authors.values()));
                    } else {
                        authorResults.innerHTML = '<div class="autocomplete-item autocomplete-empty">No authors found</div>';
                        authorResults.style.display = 'block';
                    }
                })
                .catch(err => console.error('Author autocomplete error:', err));
        }, 300);
    });

    document.addEventListener('click', (e) => {
        if (!authorInput.contains(e.target) && !authorResults.contains(e.target)) {
            authorResults.style.display = 'none';
        }
    });
}

function renderAuthorAutocomplete(blogs) {
    const html = blogs.slice(0, 5).map(blog => `
        <div class="autocomplete-item" onclick="selectAuthor('${escapeHtml(blog.author_name)}')" style="cursor: pointer;">
            <div class="autocomplete-content">
                <div class="autocomplete-title">@${escapeHtml(blog.author_name)}</div>
            </div>
        </div>
    `).join('');
    
    authorResults.innerHTML = html;
    authorResults.style.display = 'block';
}

function selectAuthor(name) {
    if (authorInput) {
        authorInput.value = name;
        authorResults.style.display = 'none';
    }
}
