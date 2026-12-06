document.addEventListener('DOMContentLoaded', function () {
  var container = document.getElementById('oidc-status');
  var url = container && container.getAttribute('data-url');
  if (!url) {
    return;
  }

  // Run one background step; follow 'next' (another step) or 'redirect' (navigate away).
  function step(url) {
    return fetch(url, {
      method: 'GET',
      credentials: 'same-origin',
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json'
      }
    })
    .then(function (response) {
      return response.text().then(function (text) {
        var data;
        try {
          data = JSON.parse(text);
        }
        catch (err) {
          throw new Error(text);
        }
        if (!response.ok || data.error) {
          var e = new Error(data.error || 'Authentication failed.');
          e.file = data.file;
          e.line = data.line;
          throw e;
        }
        return data;
      });
    })
    .then(function (data) {
      if (data.status) {
        container.textContent = data.status;
      }
      if (data.next) {
        return step(data.next);
      }
      if (data.redirect) {
        window.location.replace(data.redirect);
        return;
      }
      throw new Error('Unexpected response from server.');
    });
  }

  step(url).catch(function (err) {
    container.textContent = 'Sign-in error: ' + err.message +
      (err.file ? ' (' + err.file + ': ' + err.line + ')' : '');
  });
});

// .
