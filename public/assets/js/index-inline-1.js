
        
        document.addEventListener('click', function() {
            const video = document.querySelector('video');
            video.muted = false;
        });

        document.addEventListener('DOMContentLoaded', function() {
        const video = document.querySelector('video');
        video.play();
        
        
        video.addEventListener('pause', function() {
            video.play();
        });
        
        
        video.addEventListener('ended', function() {
            video.currentTime = 0;
            video.play();
        });
    });
    