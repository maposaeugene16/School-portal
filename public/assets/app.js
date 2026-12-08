(() => {
  const side = document.getElementById('sidebar');
  const scrim = document.getElementById('scrim');
  const open = document.getElementById('openNav');
  const close = document.getElementById('closeNav');
  const closeNav = () => { side?.classList.remove('nav-open'); scrim?.classList.remove('visible'); };
  open?.addEventListener('click', () => { side?.classList.add('nav-open'); scrim?.classList.add('visible'); });
  close?.addEventListener('click', closeNav); scrim?.addEventListener('click', closeNav);
  const modal = document.getElementById('studentModal');
  const showModal = () => modal?.classList.add('open');
  const hideModal = () => modal?.classList.remove('open');
  document.getElementById('addStudentBtn')?.addEventListener('click', showModal);
  document.getElementById('cancelModal')?.addEventListener('click', hideModal);
  document.getElementById('closeModal')?.addEventListener('click', hideModal);
  modal?.addEventListener('click', e => { if (e.target === modal) hideModal(); });
  if (new URLSearchParams(location.search).get('add') === '1') showModal();
  document.getElementById('markAllPresent')?.addEventListener('click', () => {
    document.querySelectorAll('.attendance-status').forEach(select => { select.value = 'Present'; });
  });
  document.querySelectorAll('.admission-status-select').forEach(select => {
    const form = select.closest('form');
    const field = form?.querySelector('.offer-expiry-field');
    const date = field?.querySelector('input');
    if (!field || !date) return;
    const update = () => { const offered = select.value === 'Offered'; field.hidden = !offered; date.required = offered; };
    select.addEventListener('change', update);
    update();
  });
  document.querySelector('.assignment-class')?.addEventListener('change', function () {
    const option = this.selectedOptions[0];
    const subject = document.getElementById('assessmentSubject');
    if (subject) subject.value = option?.dataset.subject || '';
  });
  const examLevel = document.getElementById('examLevel');
  const filterExamSubjects = () => {
    if (!examLevel) return;
    document.querySelectorAll('.exam-subject-option').forEach(row => {
      row.hidden = row.dataset.level !== 'Both' && row.dataset.level !== examLevel.value;
    });
  };
  examLevel?.addEventListener('change', filterExamSubjects);
  filterExamSubjects();
  document.querySelectorAll('.inventory-movement-type').forEach(type => {
    const form = type.closest('form');
    const direction = form?.querySelector('.inventory-direction-field');
    const receipts = form?.querySelectorAll('.inventory-receipt-field');
    const issue = form?.querySelector('.inventory-issue-field input');
    if (!direction || !receipts || !issue) return;
    const update = () => {
      direction.hidden = type.value !== 'Adjustment';
      receipts.forEach(field => { field.hidden = type.value !== 'Receipt'; });
      issue.required = type.value === 'Issue';
    };
    type.addEventListener('change', update);
    update();
  });
  document.getElementById('selectAllProgression')?.addEventListener('change', function () {
    document.querySelectorAll('input[name="student_ids[]"]').forEach(input => { input.checked = this.checked; });
  });
  document.addEventListener('click', event => {
    const target = event.target instanceof Element ? event.target : null;
    const printButton = target?.closest('[data-print]');
    if (printButton) { window.print(); return; }
    const confirmButton = target?.closest('[data-confirm]');
    if (confirmButton?.tagName === 'BUTTON' && !confirmButton.form?.hasAttribute('data-confirm')) {
      if (!window.confirm(confirmButton.dataset.confirm || 'Are you sure?')) event.preventDefault();
    }
  });
  document.addEventListener('submit', event => {
    const form = event.target instanceof HTMLFormElement ? event.target : null;
    if (form?.dataset.confirm && !window.confirm(form.dataset.confirm)) event.preventDefault();
  });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') { hideModal(); closeNav(); } });
})();
