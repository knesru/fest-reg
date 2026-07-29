document.addEventListener('DOMContentLoaded', function() {
    const photosInput = document.getElementById('photos');
    if (photosInput) {
        photosInput.addEventListener('change', function(e) {
            const files = e.target.files;
            const fileNames = files.length > 0
                ? 'Выбраны: ' + Array.from(files).map(file => file.name).join('<br />')
                : 'Выбрать фотографии';
            document.querySelector('#file-names').innerHTML = fileNames;
        });
    }
}); 