(() => {
  const gallery = document.getElementById('igGallery');
  const camera = document.getElementById('igCamera');
  const stage = document.getElementById('igPreviewStage');
  const selection = document.getElementById('igSelectionText');
  const count = document.getElementById('igSelectionCount');
  const caption = document.getElementById('igCaption');
  const captionCount = document.getElementById('igCaptionCount');
  const form = document.getElementById('igStudioForm');
  if (!gallery || !stage) return;

  let selected = [];
  const isMulti = gallery.multiple;
  const render = () => {
    stage.innerHTML = '';
    if (!selected.length) {
      stage.innerHTML = '<div class="ig-preview-empty"><span>＋</span><b>Your preview appears here</b><small>Select media from Gallery or Camera</small></div>';
      selection.textContent = 'No media selected';
      count.textContent = '';
      return;
    }
    selection.textContent = selected.length === 1 ? selected[0].name : selected.length + ' items selected';
    count.textContent = selected.length + (isMulti ? ' / 10' : ' selected');
    selected.forEach((file, i) => {
      const wrap = document.createElement('div');
      wrap.className = 'ig-preview-item';
      const url = URL.createObjectURL(file);
      const media = document.createElement(file.type.startsWith('video/') ? 'video' : 'img');
      media.src = url;
      if (media.tagName === 'VIDEO') { media.controls = true; media.playsInline = true; }
      else media.alt = 'Selected media preview ' + (i + 1);
      const badge = document.createElement('span');
      badge.className = 'ig-preview-index';
      badge.textContent = (i + 1) + '/' + selected.length;
      wrap.append(media, badge);
      stage.append(wrap);
    });
  };
  const applyFiles = files => {
    const incoming = Array.from(files || []);
    if (!incoming.length) return;
    const max = isMulti ? 10 : 1;
    selected = incoming.slice(0, max);
    if (incoming.length > max) selection.textContent = 'Only the first ' + max + ' files will be used.';
    const dt = new DataTransfer();
    selected.forEach(file => dt.items.add(file));
    gallery.files = dt.files;
    render();
  };
  gallery.addEventListener('change', () => applyFiles(gallery.files));
  if (camera) camera.addEventListener('change', () => {
    if (!camera.files || !camera.files.length) return;
    applyFiles(camera.files);
  });
  if (caption && captionCount) {
    const update = () => captionCount.textContent = caption.value.length + ' / 2200';
    caption.addEventListener('input', update); update();
  }
  form.addEventListener('submit', event => {
    const submitter = event.submitter;
    if (!selected.length && !gallery.files.length) {
      event.preventDefault();
      alert('Please select media from Gallery or Camera first.');
      return;
    }
    const publish = submitter && submitter.name !== 'save_draft';
    if (publish && !confirm('Publish this ' + (document.querySelector('input[name="mode"]').value).toUpperCase() + ' now?')) {
      event.preventDefault();
    }
  });
  render();
})();
