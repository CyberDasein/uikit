const landing = document.querySelector("main.landing");
if (landing) {
  setupGallery(landing);
  setupChecklist(landing);
}

function setupChecklist(root) {
  const checklist = root.querySelector(".landing-checklist");
  const form = root.querySelector(".request__form");
  const summary = form.querySelector(".request__materials");
  const selection = summary.querySelector("span");
  const boxes = [...checklist.querySelectorAll("input")];

  function update() {
    const selected = boxes.filter(box => box.checked);
    checklist.querySelector("output").textContent = `В заявке ${selected.length} из ${boxes.length}`;
    summary.hidden = !selected.length;
    selection.textContent = selected.map(box =>
      box.labels[0].querySelector("strong").textContent.toLowerCase()
    ).join(", ");
  }

  update();
  checklist.addEventListener("change", update);
  window.addEventListener("pageshow", update);
  form.addEventListener("request:sent", () => {
    update();
    const counter = window.uikitRequest?.landingCounter;
    if (counter && typeof window.ym === "function") {
      try {
        window.ym(counter, "reachGoal", "landing_lead");
      } catch {
        // Сбой аналитики не влияет на результат отправки.
      }
    }
  });
}

function setupGallery(root) {
  const dialog = root.querySelector('#project-dialog');
  const dialogImage = root.querySelector('#dialog-image');
  const dialogTitle = root.querySelector('#dialog-title');
  const dialogDescription = root.querySelector('#dialog-description');

  if (typeof dialog.showModal === 'function') {
    const viewport = dialog.querySelector('.dialog-image');
    const zoom = dialog.querySelector('.zoom');

    function setZoom(enlarged) {
      dialogImage.classList.toggle('is-zoomed', enlarged);
      zoom.classList.toggle('is-active', enlarged);
      zoom.setAttribute('aria-label', enlarged ? 'Уменьшить макет' : 'Увеличить макет');
    }

    zoom.addEventListener('click', () => {
      const position = viewport.scrollTop / viewport.scrollHeight;
      setZoom(!dialogImage.classList.contains('is-zoomed'));
      viewport.scrollTop = position * viewport.scrollHeight;
    });

    root.querySelectorAll('.project').forEach((card) => {
      card.addEventListener('click', (event) => {
        if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        dialogTitle.textContent = card.querySelector('h3').textContent;
        dialogDescription.textContent = card.dataset.description;
        dialogImage.alt = card.querySelector('img').alt;
        dialogImage.src = card.href;
        setZoom(false);
        dialog.showModal();
        viewport.scrollTo(0, 0);
      });
    });
    dialog.querySelector('.close').addEventListener('click', () => dialog.close());
    dialog.querySelector('a').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
      if (event.target !== dialog) return;
      const bounds = dialog.getBoundingClientRect();
      if (event.clientX < bounds.left || event.clientX > bounds.right ||
          event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });
  }
}
