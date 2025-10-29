// public/assets/js/app.js
$(function () {
  'use strict';

  /** -------------------------
   * Helpers
   * ------------------------- */
  function toIsoDateOrNull(v) {
    if (!v) return null;
    v = String(v).trim();
    if (!v) return null;

    // Already yyyy-mm-dd?
    if (/^\d{4}-\d{2}-\d{2}$/.test(v)) return v;

    // dd/mm/yyyy or dd-mm-yyyy or dd.mm.yyyy -> yyyy-mm-dd
    let m = v.match(/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/);
    if (m) {
      const d = String(m[1]).padStart(2, '0');
      const M = String(m[2]).padStart(2, '0');
      const y = m[3];
      return `${y}-${M}-${d}`;
    }

    // Fallback: Date.parse
    const t = Date.parse(v);
    if (!isNaN(t)) {
      const d = new Date(t);
      const yyyy = d.getFullYear();
      const mm = String(d.getMonth() + 1).padStart(2, '0');
      const dd = String(d.getDate()).padStart(2, '0');
      return `${yyyy}-${mm}-${dd}`;
    }

    // Let backend validator complain if truly invalid
    return v;
  }

  function calcAgeFromIso(iso) {
    if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return '';
    const [y, m, d] = iso.split('-').map(n => parseInt(n, 10));
    const dob = new Date(y, m - 1, d);
    const today = new Date();
    let age = today.getFullYear() - dob.getFullYear();
    const mdiff = today.getMonth() - dob.getMonth();
    if (mdiff < 0 || (mdiff === 0 && today.getDate() < dob.getDate())) age--;
    return String(age);
  }

  /** -------------------------
   * 1) Auto-calc Age on DOB change (tolerant of UK formats)
   * ------------------------- */
  $('#dob').on('change input', function () {
    const raw = $(this).val();
    const iso = toIsoDateOrNull(raw);
    const age = calcAgeFromIso(iso);
    $('#age').val(age);
  });

  /** -------------------------
   * 2) Auto-calc Total Score (Q2–Q12)
   * ------------------------- */
  function calcTotal() {
    let sum = 0;
    for (let i = 2; i <= 12; i++) {
      const v = parseFloat($('#q' + i).val());
      if (!isNaN(v)) sum += v;
    }
    $('#total_score').val(sum);
  }
  for (let i = 2; i <= 12; i++) {
    $('#q' + i).on('input', calcTotal);
  }

});
