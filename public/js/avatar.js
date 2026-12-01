(function () {
  function getPhoto(user) {
    if (!user || !user.avatarUrl) return '';
    return user.avatarUrl;
  }

  function initialsFor(user) {
    return (user.name || '?').trim().split(/\s+/).map(function (word) {
      return word[0];
    }).slice(0, 2).join('').toUpperCase();
  }

  function setAvatar(container, photo, initials, alt) {
    if (!container) return;
    var text = container.querySelector('.avatar-initials, #avatar-big-initials');
    var image = container.querySelector('img[data-profile-photo]');

    if (photo) {
      if (!image) {
        image = document.createElement('img');
        image.setAttribute('data-profile-photo', '');
        image.alt = alt || '';
        container.insertBefore(image, container.firstChild);
      }
      image.src = photo;
      image.style.display = 'block';
      image.style.width = '100%';
      image.style.height = '100%';
      image.style.objectFit = 'cover';
      image.style.borderRadius = '50%';
      if (text) text.style.display = 'none';
    } else {
      if (image) image.style.display = 'none';
      if (text) {
        text.textContent = initials;
        text.style.display = '';
      }
    }
  }

  function render(user) {
    if (!user) return;
    var photo = getPhoto(user);
    var initials = initialsFor(user);
    document.querySelectorAll('.profile-trigger__avatar').forEach(function (avatar) {
      setAvatar(avatar, photo, initials, '');
    });
    setAvatar(document.getElementById('avatar-circle'), photo, initials, user.name || 'Profile photo');
    var removeButton = document.getElementById('avatar-remove-btn');
    if (removeButton) removeButton.hidden = !photo;
  }

  function showStatus(message, isSuccess) {
    var status = document.getElementById('avatar-error');
    if (!status) return;
    status.textContent = message;
    status.classList.add('is-visible');
    status.classList.toggle('is-success', Boolean(isSuccess));
    status.classList.toggle('is-error', !isSuccess);
  }

  function removePhoto(user) {
    var formData = new FormData();
    formData.append('action', 'remove_avatar');

    fetch('/includes/profile-handler.php', {
      method: 'POST',
      body: formData
    })
    .then(function (res) { return res.json(); })
    .then(function (data) {
      if (data.success) {
        user.avatarUrl = null;
        if (window.CURRENT_USER) window.CURRENT_USER.avatarUrl = null;
        if (data.user) window.CURRENT_USER = data.user;
        render(window.CURRENT_USER || user);
        showStatus('Profile photo removed.', true);
      } else {
        showStatus(data.error || 'Could not remove your photo. Please try again.', false);
      }
    })
    .catch(function () {
      showStatus('Could not remove your photo. Please try again.', false);
    });
  }

  window.CampusOneAvatar = { render: render };

  function savePhoto(file, user) {
    if (!file.type || file.type.indexOf('image/') !== 0) {
      showStatus('Choose an image file.', false);
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      showStatus('Choose an image smaller than 5 MB.', false);
      return;
    }

    var reader = new FileReader();
    reader.onerror = function () {
      showStatus('Could not read that image. Please try another file.', false);
    };
    reader.onload = function () {
      var image = new Image();
      image.onerror = function () {
        showStatus('That image could not be opened. Please try another file.', false);
      };
      image.onload = function () {
        var scale = Math.min(1, 256 / Math.max(image.width, image.height));
        var canvas = document.createElement('canvas');
        canvas.width = Math.max(1, Math.round(image.width * scale));
        canvas.height = Math.max(1, Math.round(image.height * scale));
        canvas.getContext('2d').drawImage(image, 0, 0, canvas.width, canvas.height);
        canvas.toBlob(function (blob) {
          if (!blob) {
            showStatus('Could not process that image. Please try another file.', false);
            return;
          }

          var formData = new FormData();
          formData.append('action', 'upload_avatar');
          formData.append('avatar', blob, 'avatar.jpg');

          fetch('/includes/profile-handler.php', {
            method: 'POST',
            body: formData
          })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            if (data.success && data.avatarUrl) {
              user.avatarUrl = data.avatarUrl;
              if (data.user) {
                window.CURRENT_USER = data.user;
              } else if (window.CURRENT_USER) {
                window.CURRENT_USER.avatarUrl = data.avatarUrl;
              }
              render(window.CURRENT_USER || user);
              showStatus('Profile photo updated.', true);
            } else {
              showStatus(data.error || 'Could not save your photo. Please try again.', false);
            }
          })
          .catch(function () {
            showStatus('Could not save your photo. Please try again.', false);
          });
        }, 'image/jpeg', 0.80);
      };
      image.src = reader.result;
    };
    reader.readAsDataURL(file);
  }

  function init() {
    var user = window.CURRENT_USER || null;
    if (!user) return;

    render(user);
    var removeButton = document.getElementById('avatar-remove-btn');
    if (removeButton) {
      removeButton.addEventListener('click', function () {
        removePhoto(window.CURRENT_USER || user);
      });
    }
    var input = document.getElementById('avatar-file-input');
    if (input) {
      input.addEventListener('change', function () {
        var file = input.files && input.files[0];
        var error = document.getElementById('avatar-error');
        if (error) {
          error.textContent = '';
          error.classList.remove('is-visible', 'is-error', 'is-success');
        }
        if (file) savePhoto(file, window.CURRENT_USER || user);
        input.value = '';
      });
    }
  }

  document.addEventListener('DOMContentLoaded', init);
})();
