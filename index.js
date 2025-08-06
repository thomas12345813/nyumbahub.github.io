// DOM Elements
const slides = document.querySelectorAll('.slide');
const propertySlideshows = document.querySelectorAll('.property-slideshow');
const searchBtn = document.getElementById('searching');
const contactButtons = document.querySelectorAll('.contact-btn');
const viewButtons = document.querySelectorAll('.view-btn');

// Main Slideshow Functionality
let currentSlide = 0;

function showSlide(n) {
    slides.forEach(slide => slide.classList.remove('active'));
    currentSlide = (n + slides.length) % slides.length;
    slides[currentSlide].classList.add('active');
}

function nextSlide() {
    showSlide(currentSlide + 1);
}

// Star rating functionality
   document.querySelectorAll('.star').forEach(star => {
        star.addEventListener('click', function() {
            // Check if user is logged in as Tnant
            if (!document.body.classList.contains('logged-in')) {
                alert('Please log in as Tenant to rate properties');
                window.location.href = 'login.php';
                return;
            }

            const propertyId = this.closest('.property-rating').dataset.propertyId;
            const rating = this.dataset.rating;
            
            // Visual feedback
            this.style.transform = 'scale(1.2)';
            setTimeout(() => { this.style.transform = 'scale(1)'; }, 200);
            
            // Send rating to server
            fetch('rate_property.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    property_id: propertyId,
                    rating: rating,
                    comment: ''
                }),
                credentials: 'same-origin'
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    // Update UI
                    const ratingContainer = this.closest('.property-rating');
                    ratingContainer.querySelectorAll('.star').forEach((s, i) => {
                        s.style.color = i < rating ? '#ffcc00' : '#ddd';
                    });
                    
                    // Update average rating display
                    if (data.average_rating) {
                        const ratingText = ratingContainer.querySelector('.rating-text');
                        if (ratingText) {
                            ratingText.textContent = `(${data.average_rating.toFixed(1)})`;
                            ratingContainer.dataset.avgRating = data.average_rating;
                        }
                    }
                } else {
                    throw new Error(data.error || 'Unknown error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Failed to submit rating: ' + error.message);
            });
        });
        
    star.addEventListener('mouseover', function() {
            const rating = this.dataset.rating;
            const container = this.closest('.property-rating');
            container.querySelectorAll('.star').forEach(s => {
                s.style.color = '#ddd'; 
            });
            // Color from left
            container.querySelectorAll('.star').forEach((s, i) => {
                if (i < rating) {
                    s.style.color = '#ffcc00';
                }
            });
        });
        
        star.addEventListener('mouseout', function() {
            const container = this.closest('.property-rating');
            const avgRating = parseFloat(container.dataset.avgRating) || 0;
            container.querySelectorAll('.star').forEach((s, i) => {
                s.style.color = i < avgRating ? '#ffcc00' : '#ddd';
            });
        });
    });

// Property Slideshow Functionality
function initPropertySlideshows() {
    propertySlideshows.forEach(slideshow => {
        const slides = slideshow.querySelectorAll('.property-slide');
        if (slides.length <= 1) return;
        
        let currentIndex = 0;
        let interval;
        
        function startInterval() {
            interval = setInterval(() => {
                slides[currentIndex].classList.remove('active');
                currentIndex = (currentIndex + 1) % slides.length;
                slides[currentIndex].classList.add('active');
            }, 5000);
        }
        
        startInterval();
        
        // Pause on hover
        slideshow.addEventListener('mouseenter', () => clearInterval(interval));
        slideshow.addEventListener('mouseleave', startInterval);
    });
}

// Slideshow Navigation
function navigateSlide(button, direction) {
    const slideshow = button.closest('.property-slideshow');
    const slides = slideshow.querySelectorAll('.property-slide');
    let currentIndex = 0;
    
    slides.forEach((slide, index) => {
        if (slide.classList.contains('active')) {
            currentIndex = index;
            slide.classList.remove('active');
        }
    });
    
    let newIndex = currentIndex + direction;
    if (newIndex < 0) newIndex = slides.length - 1;
    if (newIndex >= slides.length) newIndex = 0;
    
    slides[newIndex].classList.add('active');
}

// Search Functionality
function searchProperties() {
    const searchTerm = document.getElementById('search-bar').value;
    const districtFilter = document.getElementById('filter-district').value;
    
    // Redirect with district filter only
    window.location.href = `search.php?search=${encodeURIComponent(searchTerm)}&district=${districtFilter}`;
}

// Helper Functions
function escapeHtml(unsafe) {
    return unsafe
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
}

// Responsive Adjustments
function adjustSlideshow() {
    const slideshow = document.querySelector('.slideshow');
    if (window.innerWidth < 768) {
        slideshow.style.height = '300px';
    } else {
        slideshow.style.height = '500px';
    }
}
