// Student Hub behaviour: validation, AJAX (JSON and XML)
(function () {
  'use strict';
  var rules = {
    title: [/^[A-Za-z0-9\u00C0-\u024F\u0600-\u06FF &.,()'\-]{3,80}$/, 'Title: 3-80 letters, numbers or basic punctuation.'],
    due_date: [/^\d{4}-\d{2}-\d{2}$/, 'Date must be YYYY-MM-DD.'],
    name: [/^[A-Za-z\u00C0-\u024F\u0600-\u06FF .'\-]{2,60}$/, 'Name: 2-60 letters.'],
    email: [/^(?=.{6,100}$)[^\s@]+@[^\s@]+\.[^\s@]{2,}$/, 'Enter an email like name@example.com.'],
    password: [/^(?=.*[A-Za-z])(?=.*\d).{8,64}$/, 'Password: 8-64 characters with letters and numbers.'],
    message: [/^[\s\S]{10,1000}$/, 'Message: 10-1000 characters.']
  };
  function byId(id) { return document.getElementById(id); }
  // Creates an element; textContent keeps user data from running as HTML
  function make(tag, text, cls) {
    var el = document.createElement(tag);
    el.textContent = text || '';
    if (cls) { el.className = cls; }
    return el;
  }
  function request(url, data, done) {
    var xhr = new XMLHttpRequest();
    xhr.open(data ? 'POST' : 'GET', url);
    xhr.onload = function () { done(xhr); };
    xhr.onerror = function () { byId('status').textContent = 'Cannot reach the server.'; };
    xhr.send(data || null);
  }
  function parseJson(text) {
    try { return JSON.parse(text); } catch (e) { return { message: 'Server error. Is PHP running?' }; }
  }
  function showErrors(form, errors) {
    Array.prototype.forEach.call(form.querySelectorAll('.error'), function (box) {
      box.textContent = errors[box.id.split('-').slice(-2)[0]] || '';
    });
  }
  function validate(form) {
    var errors = {};
    Object.keys(rules).forEach(function (key) {
      var input = form.elements[key];
      if (input && !rules[key][0].test(input.value.trim())) { errors[key] = rules[key][1]; }
    });
    showErrors(form, errors);
    return Object.keys(errors).length === 0;
  }
  function handleForm(form, url, after) {
    form.addEventListener('submit', function (event) {
      event.preventDefault();
      byId('status').textContent = '';
      if (!validate(form)) { return; }
      request(url, new FormData(form), function (xhr) {
        var reply = parseJson(xhr.responseText);
        showErrors(form, reply.errors || {});
        byId('status').textContent = reply.message || '';
        if (xhr.status === 201) { form.reset(); if (after) { after(); } }
      });
    });
  }
  function loadDeadlines() {
    request('api.php?action=list', null, function (xhr) {
      var list = byId('deadline-list'), items = parseJson(xhr.responseText);
      list.textContent = '';
      if (xhr.status === 401) { byId('deadline-form').className = 'hidden'; list.appendChild(make('li')).appendChild(make('a', 'Log in to see your deadlines')).href = 'login.html'; return; }
      if (!Array.isArray(items)) { byId('status').textContent = items.message; return; }
      items.forEach(function (item) {
        var li = make('li'), button = make('button', 'Delete', 'delete');
        button.type = 'button';
        button.addEventListener('click', function () { removeDeadline(item.id); });
        li.appendChild(make('span', item.title));
        li.appendChild(make('span', 'Due ' + item.due_date, 'due'));
        li.appendChild(button);
        list.appendChild(li);
      });
    });
  }
  function removeDeadline(id) {
    var data = new FormData();
    data.append('id', id);
    request('api.php?action=delete', data, loadDeadlines);
  }
  function text(node, tag) { return node.getElementsByTagName(tag)[0].textContent; }
  
function loadResources(box) {
  request('resources.xml.php', null, function (xhr) {
    console.log('Resources response status:', xhr.status);
    console.log('Response:', xhr.responseText);

    if (xhr.status !== 200) {
      box.textContent = 'Resources could not be loaded.';
      return;
    }

    var xml = xhr.responseXML;

    if (!xml) {
      var parser = new DOMParser();
      xml = parser.parseFromString(xhr.responseText, 'application/xml');
    }

    if (xml.getElementsByTagName('parsererror').length > 0) {
      box.textContent = 'Error parsing resources XML.';
      return;
    }

    var resources = xml.getElementsByTagName('resource');
    console.log('Resources found:', resources.length);

    box.textContent = '';

    if (resources.length === 0) {
      box.textContent = 'No resources available.';
      return;
    }

    var groups = {};

    Array.prototype.forEach.call(resources, function (r) {
      var category = text(r, 'category');
      var title = text(r, 'title');
      var description = text(r, 'description');
      var url = text(r, 'url');

      if (!groups[category]) {
        var group = make('div', '', 'resource-group');
        group.appendChild(make('h2', category));

        groups[category] = make('div', '', 'grid');
        group.appendChild(groups[category]);

        box.appendChild(group);
      }

      var card = make('div', '', 'card');
      var link = make('a', 'Visit ' + title, 'card-link');

      link.href = url;

      if (url.startsWith('http')) {
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
      }

      card.appendChild(make('h3', title));
      card.appendChild(make('p', description));
      card.appendChild(link);

      groups[category].appendChild(card);
    });
  });
}

  function showAccount() {
    request('api.php?action=me', null, function (xhr) {
      var name = parseJson(xhr.responseText).name;
      byId('account').className = name ? '' : 'hidden';
      byId('guest').className = name ? 'hidden' : 'grid';
      byId('account-name').textContent = name ? 'You are logged in as ' + name + '.' : '';
    });
  }
  if (byId('login-form')) {
    handleForm(byId('login-form'), 'api.php?action=login', showAccount);
    handleForm(byId('register-form'), 'api.php?action=register', showAccount);
    byId('logout').addEventListener('click', function () {
      request('api.php?action=logout', new FormData(), function () { byId('status').textContent = 'Logged out.'; showAccount(); });
    });
    showAccount();
  }
  if (byId('deadline-form')) { handleForm(byId('deadline-form'), 'api.php?action=add', loadDeadlines); loadDeadlines(); }
  if (byId('contact-form')) { handleForm(byId('contact-form'), 'api.php?action=contact'); }
  if (byId('resource-list')) { loadResources(byId('resource-list')); }
}());
