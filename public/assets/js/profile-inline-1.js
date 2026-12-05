
 
document.querySelector('.profile-image-container').addEventListener('click', function() {
    document.getElementById('profile_picture').click();
});


document.getElementById('profile_picture').addEventListener('change', function(e) {
    if (e.target.files && e.target.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('preview-image').src = e.target.result;
            document.querySelector('.profile-picture').src = e.target.result;
        }
        reader.readAsDataURL(e.target.files[0]);
    }
});


document.querySelector('.profile-form').addEventListener('submit', function(e) {
    const newPassword = document.getElementById('new_password').value;
    const confirmPassword = document.getElementById('confirm_password').value;

    if (newPassword && newPassword !== confirmPassword) {
        e.preventDefault();
        alert('Passwords do not match!');
    }
});

