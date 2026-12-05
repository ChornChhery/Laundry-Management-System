
        const signUpButton = document.getElementById('signUp');
        const signInButton = document.getElementById('signIn');
        const container = document.querySelector('.container');

        if (signUpButton) {
            signUpButton.addEventListener('click', () => {
                container.classList.add('right-panel-active');
            });
        }

        if (signInButton) {
            signInButton.addEventListener('click', () => {
                container.classList.remove('right-panel-active');
            });
        }

        
        function switchToSignUp() {
            container.classList.add('right-panel-active');
        }

        function switchToSignIn() {
            container.classList.remove('right-panel-active');
        }

        
        setTimeout(() => {
            const notification = document.getElementById('notification');
            if (notification) {
                notification.style.animation = 'fadeOut 0.4s ease-in forwards';
                setTimeout(() => {
                    notification.remove();
                }, 400);
            }
        }, 3000);

        function closeNotification() {
            const notification = document.getElementById('notification');
            if (notification) {
                notification.style.animation = 'fadeOut 0.4s ease-in forwards';
                setTimeout(() => {
                    notification.remove();
                }, 400);
            }
        }
    