document.addEventListener('DOMContentLoaded', function() {
    // Find all file inputs that handle images
    const fileInputs = document.querySelectorAll('input[type="file"][accept*="image"]');

    fileInputs.forEach(input => {

        input.addEventListener('change', function(e) {
            const file = this.files[0];
            if (!file) return;

            // Ensure it's an image
            if (!file.type.startsWith('image/')) {
                return;
            }

            const reader = new FileReader();
            
            reader.onload = function(e) {
                const previewContainer = input.closest('.form-group');
                let previewImg = previewContainer.querySelector('img.image-preview');
                
                if (!previewImg) {
                    // Try to find any img in the container if class not set
                    const existingImgs = previewContainer.querySelectorAll('img');
                    if (existingImgs.length > 0) {
                        previewImg = existingImgs[0];
                        previewImg.classList.add('image-preview'); // Add class for future reference
                    }
                }

                if (previewImg) {
                    // Update existing image
                    previewImg.src = e.target.result;
                    previewImg.style.display = 'block';
                } else {
                    // Create new preview image
                    previewImg = document.createElement('img');
                    previewImg.classList.add('image-preview');
                    previewImg.src = e.target.result;
                    previewImg.alt = "Image Preview";
                    
                    // Style it
                    previewImg.style.maxHeight = '200px';
                    previewImg.style.width = 'auto';
                    previewImg.style.maxWidth = '100%';
                    previewImg.style.borderRadius = '4px';
                    previewImg.style.marginBottom = '1rem';
                    previewImg.style.display = 'block';
                    previewImg.style.objectFit = 'cover';

                    // Insert before the input
                    input.parentNode.insertBefore(previewImg, input);
                }
            };

            reader.readAsDataURL(file);
        });
    });
});
