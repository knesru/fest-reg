document.addEventListener('DOMContentLoaded', function() {
    const photoInput = document.getElementById('photos');
    const fileNames = document.getElementById('file-names');
    const znakAutoInput = document.getElementById('znak_auto');
    if (!photoInput || !fileNames || !znakAutoInput) {
        return;
    }

    const znakAuto = (znakAutoInput.value || '').trim();
    let uploadedFiles = [];
    let previews = [];

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function parseJsonResponse(response) {
        return response.text().then(function(text) {
            if (!text) {
                throw new Error('Пустой ответ сервера');
            }
            try {
                return JSON.parse(text);
            } catch (e) {
                throw new Error('Некорректный ответ сервера');
            }
        });
    }

    function handleUploadError(message) {
        console.error('Photo upload error:', message);
        alert(message || 'Произошла ошибка при загрузке файлов');
    }

    function syncPreviewsLength() {
        while (previews.length < uploadedFiles.length) {
            previews.push('');
        }
        if (previews.length > uploadedFiles.length) {
            previews = previews.slice(0, uploadedFiles.length);
        }
    }

    function loadUploadedFiles() {
        if (!znakAuto) {
            uploadedFiles = [];
            previews = [];
            updateFileList();
            return;
        }

        fetch('/photos/uploaded?znak_auto=' + encodeURIComponent(znakAuto))
            .then(parseJsonResponse)
            .then(function(data) {
                uploadedFiles = Array.isArray(data.files) ? data.files : [];
                previews = Array.isArray(data.previews) ? data.previews : [];
                syncPreviewsLength();
                updateFileList();
            })
            .catch(function(error) {
                console.error('Failed to load uploaded photos:', error);
                uploadedFiles = [];
                previews = [];
                updateFileList();
            });
    }

    loadUploadedFiles();

    photoInput.addEventListener('change', function(e) {
        const files = Array.from(e.target.files || []);
        if (files.length === 0) {
            return;
        }
        if (!znakAuto) {
            handleUploadError('Не указан госномер автомобиля');
            e.target.value = '';
            return;
        }

        const formData = new FormData();
        files.forEach(function(file) {
            formData.append('photos[]', file);
        });
        formData.append('znak_auto', znakAuto);

        fetch('/photos/upload', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': getCsrfToken(),
                'Accept': 'application/json'
            },
            credentials: 'same-origin'
        })
            .then(function(response) {
                return parseJsonResponse(response).then(function(data) {
                    return { response: response, data: data };
                });
            })
            .then(function(result) {
                const response = result.response;
                const data = result.data;

                if (!response.ok || data.success === false) {
                    handleUploadError(data.error || 'Произошла ошибка при загрузке файлов');
                    return;
                }

                if (data.error) {
                    alert(data.error);
                }

                if (Array.isArray(data.files) && data.files.length > 0) {
                    if (!Array.isArray(uploadedFiles)) {
                        uploadedFiles = [];
                    }
                    if (!Array.isArray(previews)) {
                        previews = [];
                    }
                    uploadedFiles = uploadedFiles.concat(data.files);
                    previews = previews.concat(Array.isArray(data.previews) ? data.previews : []);
                    syncPreviewsLength();
                    updateFileList();
                } else if (typeof data.total === 'number') {
                    loadUploadedFiles();
                }

                e.target.value = '';
            })
            .catch(function(error) {
                handleUploadError(error && error.message ? error.message : null);
                e.target.value = '';
            });
    });

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function escapeAttr(value) {
        return escapeHtml(value).replace(/'/g, '&#39;');
    }

    function updateFileList() {
        if (!Array.isArray(uploadedFiles) || uploadedFiles.length === 0) {
            fileNames.innerHTML = 'Нет загруженных файлов';
            return;
        }

        syncPreviewsLength();

        fileNames.innerHTML = uploadedFiles.map(function(file, index) {
            const safeName = escapeAttr(file);
            const preview = previews[index] || '';
            const previewHtml = preview
                ? '<div class="preview-container me-2" style="width: 64px; height: 64px; overflow: hidden; border: 1px solid #ddd; border-radius: 4px; background: #fff;">' +
                    '<img src="' + preview + '" alt="Фото ' + (index + 1) + '" style="width: 100%; height: 100%; object-fit: contain;">' +
                  '</div>'
                : '';

            return '<div class="d-flex align-items-center mb-2">' +
                previewHtml +
                '<span class="me-2">Фото ' + (index + 1) + '</span>' +
                '<button type="button" class="btn btn-sm btn-del-danger" data-photo-file="' + safeName + '">' +
                    '&times;' +
                '</button>' +
            '</div>';
        }).join('');

        fileNames.querySelectorAll('[data-photo-file]').forEach(function(button) {
            button.addEventListener('click', function() {
                deleteFile(button.getAttribute('data-photo-file'));
            });
        });
    }

    function deleteFile(filename) {
        if (!filename) {
            return;
        }

        const index = uploadedFiles.indexOf(filename);

        fetch('/photos/delete', {
            method: 'DELETE',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                znak_auto: znakAuto,
                filename: filename
            })
        })
            .then(parseJsonResponse)
            .then(function(data) {
                if (data.success) {
                    uploadedFiles = uploadedFiles.filter(function(f) { return f !== filename; });
                    if (index >= 0) {
                        previews.splice(index, 1);
                    }
                    updateFileList();
                } else if (data.error) {
                    alert(data.error);
                }
            })
            .catch(function(error) {
                console.error('Error:', error);
                alert('Произошла ошибка при удалении файла');
            });
    }
});
