async function loadVideos() {
  const box = document.getElementById('vid-alert');

  try {
    const result = await api('/projects/' + projectId + '/video-links');

    const rows = result.data.map((video) => el('tr', {},
      el('td', {}, 'v' + video.version),
      el('td', {}, video.title),
      el('td', {}, el('span', { class: 'badge text-bg-secondary' }, video.platform_label)),
      el('td', {}, video.created_by || '-'),
      el('td', {}, formatDate(video.created_at.slice(0, 10))),
      el('td', { class: 'text-end' },
        el('a', {
          class: 'btn btn-sm btn-outline-primary me-1',
          href: video.url,
          target: '_blank',
          rel: 'noopener noreferrer',
        }, 'Buka'),
        canEdit
          ? el('button', { class: 'btn btn-sm btn-outline-danger', onclick: () => deleteVideo(video) }, 'Hapus')
          : ''
      )
    ));

    document.getElementById('vid-rows').replaceChildren(...rows);
    document.getElementById('vid-empty').classList.toggle('d-none', rows.length > 0);
    document.getElementById('vid-form').classList.toggle('d-none', !canEdit);
  } catch (error) {
    box.textContent = formatError(error);
    box.classList.remove('d-none');
  }
}

async function saveVideo(event) {
  event.preventDefault();

  const box = document.getElementById('vid-alert');
  box.classList.add('d-none');

  try {
    await api('/projects/' + projectId + '/video-links', {
      method: 'POST',
      body: {
        title: document.getElementById('v-title').value,
        platform: document.getElementById('v-platform').value,
        url: document.getElementById('v-url').value,
      },
    });

    document.getElementById('v-title').value = '';
    document.getElementById('v-url').value = '';
    await loadVideos();
  } catch (error) {
    box.textContent = formatError(error);
    box.classList.remove('d-none');
  }
}

async function deleteVideo(video) {
  if (!confirm('Hapus link "' + video.title + '" (v' + video.version + ')?')) {
    return;
  }

  try {
    await api('/video-links/' + video.id, { method: 'DELETE' });
    await loadVideos();
  } catch (error) {
    const box = document.getElementById('vid-alert');
    box.textContent = formatError(error);
    box.classList.remove('d-none');
  }
}

document.getElementById('vid-form').addEventListener('submit', saveVideo);
