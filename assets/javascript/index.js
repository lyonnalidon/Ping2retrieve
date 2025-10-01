// Modal functionality
        const authModal = document.getElementById('authModal');
        const getStartedBtn = document.getElementById('getStartedBtn');
        const reportItemBtn = document.getElementById('reportItemBtn');
        const browseItemsBtn = document.getElementById('browseItemsBtn');
        const authTabs = document.querySelectorAll('.auth-tab');
        const loginForm = document.getElementById('loginForm');
        const signupForm = document.getElementById('signupForm');
        const switchLinks = document.querySelectorAll('.switch-form a');
        
        // Open modal when clicking "Get Started"
        getStartedBtn.addEventListener('click', () => {
            authModal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
        
        // Other buttons also open the modal
        reportItemBtn.addEventListener('click', () => {
            authModal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
        
        browseItemsBtn.addEventListener('click', () => {
            authModal.style.display = 'block';
            document.body.style.overflow = 'hidden';
        });
        
        // Close modal
        function closeModal() {
            authModal.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
        
        // Close modal when clicking outside
        window.addEventListener('click', (e) => {
            if (e.target === authModal) {
                closeModal();
            }
        });
        
        // Switch between login and signup tabs
        authTabs.forEach(tab => {
            tab.addEventListener('click', () => {
                // Update active tab
                authTabs.forEach(t => t.classList.remove('active'));
                tab.classList.add('active');
                
                // Show corresponding form
                const tabName = tab.getAttribute('data-tab');
                if (tabName === 'login') {
                    loginForm.style.display = 'block';
                    signupForm.style.display = 'none';
                } else {
                    loginForm.style.display = 'none';
                    signupForm.style.display = 'block';
                }
            });
        });
        
        // Switch between forms using the links at the bottom
        switchLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const target = link.getAttribute('data-switch');
                
                // Update tabs
                authTabs.forEach(tab => {
                    tab.classList.remove('active');
                    if (tab.getAttribute('data-tab') === target) {
                        tab.classList.add('active');
                    }
                });
                
                // Show corresponding form
                if (target === 'login') {
                    loginForm.style.display = 'block';
                    signupForm.style.display = 'none';
                } else {
                    loginForm.style.display = 'none';
                    signupForm.style.display = 'block';
                }
            });
        });
        
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });
        
        // Animation on scroll
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate');
                }
            });
        }, {
            threshold: 0.1
        });
        
        document.querySelectorAll('.feature-card, .significance-card').forEach(card => {
            observer.observe(card);
        });

        // Function to reset the signup form
        function resetSignupForm() {
            const signupForm = document.getElementById('signupForm');
            if (signupForm) {
                signupForm.reset();
            }
        }
        // Reset the signup form when the modal is closed
        window.addEventListener('DOMContentLoaded', function() {
            resetSignupForm();
        });

        function showFeedback(message, redirectUrl) {
            const modal = document.getElementById('feedbackModal');
            const msg = document.getElementById('feedbackMessage');
            modal.style.display = 'flex';
            msg.textContent = message;
            function closeModalAndRedirect() {
                modal.style.display = 'none';
                if (redirectUrl) window.location.href = redirectUrl;
            }
            document.getElementById('closeFeedback').onclick = closeModalAndRedirect;
            document.getElementById('okFeedback').onclick = closeModalAndRedirect;
            modal.onclick = function(e) {
                if (e.target === modal) {
                    // do nothing
                }
            };
        }
