
        const signUpButton = document.getElementById('signUp');
        const signInButton = document.getElementById('signIn');
        const container = document.querySelector('.container');
        const signUpContainer = document.querySelector('.sign-up-container');
        const signInContainer = document.querySelector('.sign-in-container');
        const overlayLeft = document.querySelector('.overlay-left');
        const overlayRight = document.querySelector('.overlay-right');

        function syncPanels() {
            const signUpActive = container.classList.contains('right-panel-active');
            if (signUpContainer) signUpContainer.inert = !signUpActive;
            if (signInContainer) signInContainer.inert = signUpActive;
            if (overlayLeft) overlayLeft.inert = !signUpActive;
            if (overlayRight) overlayRight.inert = signUpActive;
        }

        syncPanels();

        if (signUpButton) {
            signUpButton.addEventListener('click', () => {
                container.classList.add('right-panel-active');
                syncPanels();
            });
        }

        if (signInButton) {
            signInButton.addEventListener('click', () => {
                container.classList.remove('right-panel-active');
                syncPanels();
            });
        }

        
        function switchToSignUp() {
            container.classList.add('right-panel-active');
            syncPanels();
        }

        function switchToSignIn() {
            container.classList.remove('right-panel-active');
            syncPanels();
        }

        
        setTimeout(() => {
            const notification = document.getElementById('notification');
            if (notification) {
                notification.style.animation = 'fadeOut 0.4s ease-in forwards';
                setTimeout(() => {
                    notification.remove();
                }, 400);
            }
        }, 8000);

        function closeNotification() {
            const notification = document.getElementById('notification');
            if (notification) {
                notification.style.animation = 'fadeOut 0.4s ease-in forwards';
                setTimeout(() => {
                    notification.remove();
                }, 400);
            }
        }
    