const search  = document.getElementById('search');
const course  = document.getElementById('course-filter');
const items   = document.querySelectorAll('#deck-list .deck-card');
const empty   = document.getElementById('no-results');

function applyFilter() {
  const q = search.value.trim().toLowerCase();
  const c = course.value;
  let visible = 0;

  items.forEach((li) => {
    const matches =
      (c === '' || li.dataset.course === c) &&
      li.dataset.text.includes(q);
    li.hidden = !matches;
    if (matches) visible++;
  });

  empty.hidden = visible !== 0 || items.length === 0;
}

search.addEventListener('input', applyFilter);
course.addEventListener('change', applyFilter);