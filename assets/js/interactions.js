// window.BASE_URL is set in base.twig

async function toggleSave(btn) {
    const slug = btn.dataset.blogSlug;
    if (!slug) {
        console.error("No blog slug found on button");
        return;
    }
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    try {
        const response = await fetch(`${window.BASE_URL}/blogs/${slug}/save`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            }
        });
        
        if (response.status === 401) {
            window.location.href = `${window.BASE_URL}/auth/login?redirect=` + encodeURIComponent(window.location.pathname);
            return;
        }

        const data = await response.json();
        if (data.status === 'success') {
            const svg = btn.querySelector('svg');
            if (data.is_saved) {
                svg.setAttribute('fill', 'currentColor');
                btn.classList.add('saved');
            } else {
                svg.setAttribute('fill', 'none');
                btn.classList.remove('saved');
            }
        } else {
            console.error(data.message);
        }
    } catch (e) {
        console.error('Error toggling save', e);
    }
}

async function toggleLike(btn) {
    const slug = btn.dataset.blogSlug;
    if (!slug) { return; }
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    try {
        const response = await fetch(`${window.BASE_URL}/blogs/${slug}/like`, { 
            method: 'POST', 
            headers: { 
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken 
            } 
        });

        if (response.status === 401) {
            window.location.href = `${window.BASE_URL}/auth/login?redirect=` + encodeURIComponent(window.location.pathname);
            return;
        }

        const data = await response.json();
        if (data.status === 'success') {
            const svg = btn.querySelector('svg');
            const count = btn.querySelector('.like-count');
            
            if (data.is_liked) {
                btn.classList.add('liked');
                // svg fill handled by css or attribute
                svg.setAttribute('fill', 'currentColor');
            } else {
                btn.classList.remove('liked');
                svg.setAttribute('fill', 'none');
            }
            if(count) count.textContent = data.count;
        }
    } catch (e) {
        console.error('Error toggling like', e);
    }
}

async function toggleFollow(btn, userId) {
    if (!userId) return;
    
    // Optimistic UI update
    const isFollowing = btn.textContent.trim() === 'Following';
    const originalText = btn.textContent;
    const originalClass = btn.className;
    
    btn.textContent = isFollowing ? 'Follow' : 'Following';
    if(isFollowing) {
        btn.classList.remove('following');
    } else {
        btn.classList.add('following');
    }
    btn.disabled = true;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    try {
        const response = await fetch(`${window.BASE_URL}/users/${userId}/follow`, {
            method: 'POST',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': csrfToken
            }
        });
        
        if (response.status === 401) {
            window.location.href = `${window.BASE_URL}/auth/login?redirect=` + encodeURIComponent(window.location.pathname);
            return;
        }

        const data = await response.json();
        
        if (data.status === 'success') {
             btn.disabled = false;
            btn.textContent = data.is_following ? 'Following' : 'Follow';
            if (data.is_following) {
                btn.classList.add('following');
            } else {
                 btn.classList.remove('following');
            }
            
            // Update counts if they exist on page
            const followersCountElement = document.getElementById('followers-count');
            if (followersCountElement) {
                followersCountElement.textContent = data.followers_count;
            }
        } else {
            console.error(data.message);
            // Revert on error
            btn.textContent = originalText;
            btn.className = originalClass;
            btn.disabled = false;
        }
    } catch (e) {
        console.error('Error toggling follow', e);
        btn.disabled = false;
        btn.textContent = originalText;
        btn.className = originalClass;
    }
}
