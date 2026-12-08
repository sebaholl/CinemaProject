// Entry point for the full-screen 3D booking page. Replaces the prototype's main.js.
// It loads real seat data from PHP, boots the (unchanged) CinemaScene, keeps the
// booking panel in sync, and hands the chosen seats to checkout.php.
//
// Seat picking mirrors the 2D plan: set a ticket count, then tap ONE seat to grab
// that many seats side by side in the same row at once, with a hover preview of the
// block. All of that lives here (our wiring layer) by overriding two methods on the
// CinemaScene instance, so the engine file itself stays exactly as copied from the
// Cinema3D prototype repo.
//
// IMPORTANT: the seat rules here are only for friendly on-screen messages. The real
// checks (max seats, no single gap, seat still free) run again in PHP at checkout,
// because anything in the browser can be bypassed.

import { CinemaScene } from './CinemaScene.js';
import { buildSeatLayout } from './seat-layout.js';

const sceneEl = document.querySelector('#scene');
const elements = {
  scene: sceneEl,
  reset: document.querySelector('#reset-view'),
  toast: document.querySelector('#toast'),
  ticketCount: document.querySelector('#ticket-count'),
  ticketMinus: document.querySelector('#ticket-minus'),
  ticketPlus: document.querySelector('#ticket-plus'),
  seatsEmpty: document.querySelector('#seats-empty'),
  seatsList: document.querySelector('#seats-list'),
  seatsHint: document.querySelector('#seats-hint'),
  totalValue: document.querySelector('#total-value'),
  checkout: document.querySelector('#checkout'),
  form: document.querySelector('#booking-form'),
  loginNotice: document.querySelector('#checkout-login-notice'),
  loginLink: document.querySelector('#checkout-login-link'),
  seatsField: document.querySelector('#seats-field'),
  back2d: document.querySelector('#back-2d'),
};

// Seat colours, mirrored from CinemaScene's own palette so we can repaint seats for
// the block selection/preview without reaching into the (unchanged) engine file.
const SEAT_COLORS = {
  available: 0x16295c,
  selected: 0xf2bd48,
  hover: 0xc6cedd,
};

const MIN_TICKETS = 1;
let MAX_TICKETS = 5; // overwritten by the server's maxSeats

let ticketCount = 2;
let selectedSeats = [];
let allSeats = [];
let cinema;
let toastTimer;

// Index seats by "ROW:NUMBER" so we can find a seat's neighbours quickly.
let seatByRowNum = new Map();
let anchorSeat = null;  // the seat a block starts from (so count changes can re-grow it)
let previewSeats = [];  // seats currently painted as a hover preview

function seatAt(row, number) {
  const seat = seatByRowNum.get(row + ':' + number);
  return seat && seat.status === 'available' ? seat : null;
}

// Build a run of up to `n` seats that sit side by side in the same row, starting
// from the given seat and growing right first, then left. An occupied seat or the
// end of the row stops the run, so the block is always gap-free. (Same idea as the
// 2D plan in assets/js/booking.js.)
function contiguousBlock(row, startNum, n) {
  const first = seatAt(row, startNum);
  if (!first) return [];
  const block = [first];
  let right = startNum + 1;
  while (block.length < n && seatAt(row, right)) { block.push(seatAt(row, right)); right += 1; }
  let left = startNum - 1;
  while (block.length < n && seatAt(row, left)) { block.unshift(seatAt(row, left)); left -= 1; }
  return block;
}

function showToast(message) {
  if (!elements.toast) return;
  window.clearTimeout(toastTimer);
  elements.toast.textContent = message;
  elements.toast.hidden = false;
  requestAnimationFrame(() => elements.toast.classList.add('toast--visible'));
  toastTimer = window.setTimeout(() => {
    elements.toast.classList.remove('toast--visible');
    window.setTimeout(() => { elements.toast.hidden = true; }, 240);
  }, 2800);
}

// --- Client mirror of the "no single gap" rule (friendly message only) ----------
// Returns true if booking `selectedIds` would strand a lone empty seat between two
// occupied seats in any row. Row ends are treated as open (a single empty seat at the end of a row is ok).
function wouldLeaveSingleGap(selectedIds) {
  const chosen = new Set(selectedIds);
  const rows = {};
  allSeats.forEach((s) => {
    (rows[s.row] = rows[s.row] || []).push(s);
  });

  return Object.values(rows).some((row) => {
    const ordered = row.slice().sort((a, b) => a.number - b.number);
    const occupied = ordered.map((s) => s.status === 'occupied' || chosen.has(s.seatId));
    for (let i = 1; i < ordered.length - 1; i += 1) {
      if (!occupied[i] && occupied[i - 1] && occupied[i + 1]) return true;
    }
    return false;
  });
}

function renderBooking() {
  const count = selectedSeats.length;

  if (elements.seatsEmpty) elements.seatsEmpty.hidden = count > 0;
  if (elements.seatsList) {
    elements.seatsList.hidden = count === 0;
    elements.seatsList.innerHTML = selectedSeats
      .map((seat) => `<li class="bk-seats__item"><span>${seat.id}</span><span>${seat.price} kr</span></li>`)
      .join('');
  }

  const total = selectedSeats.reduce((sum, seat) => sum + (seat.price || 0), 0);
  if (elements.totalValue) elements.totalValue.textContent = `${total} kr`;

  // Keep the hidden field in sync with the real DB seat ids, in selection order.
  if (elements.seatsField) {
    elements.seatsField.value = selectedSeats.map((s) => s.seatId).join(',');
  }

  const remaining = ticketCount - count;
  if (elements.seatsHint) {
    if (count === 0) {
      elements.seatsHint.hidden = false;
      elements.seatsHint.textContent = `Tap a seat to grab ${ticketCount} together.`;
    } else if (remaining > 0) {
      // The tapped spot did not have enough seats side by side for the whole group.
      elements.seatsHint.hidden = false;
      elements.seatsHint.textContent = `Only ${count} seat${count === 1 ? '' : 's'} fit together there — tap another spot for ${ticketCount}.`;
    } else {
      elements.seatsHint.hidden = true;
    }
  }
  if (elements.checkout) elements.checkout.disabled = count === 0 || remaining > 0;

  // "Return to 2D view" carries the current seats back to the seat plan (?seats=ids).
  if (elements.back2d) {
    const base = elements.back2d.dataset.base;
    elements.back2d.href = count ? `${base}&seats=${selectedSeats.map((s) => s.seatId).join(',')}` : base;
  }
}

// Paint the given block as the current selection, clearing any previous selection.
function selectBlockInScene(block) {
  if (!cinema) return;
  clearPreview();
  [...cinema.selectedSeats.values()].forEach((s) => cinema.setSeatColor(s, SEAT_COLORS.available));
  cinema.selectedSeats.clear();
  block.forEach((s) => {
    cinema.selectedSeats.set(s.id, s);
    cinema.setSeatColor(s, SEAT_COLORS.selected);
  });
  cinema.emitSelection(); // -> onSelectionChange -> renderBooking()
}

function clearSelectionInScene() {
  if (!cinema) return;
  [...cinema.selectedSeats.values()].forEach((s) => cinema.setSeatColor(s, SEAT_COLORS.available));
  cinema.selectedSeats.clear();
  cinema.emitSelection();
}

function clearPreview() {
  if (!cinema) return;
  previewSeats.forEach((s) => {
    if (!cinema.selectedSeats.has(s.id)) cinema.setSeatColor(s, SEAT_COLORS.available);
  });
  previewSeats = [];
}

function setTicketCount(next) {
  ticketCount = Math.min(MAX_TICKETS, Math.max(MIN_TICKETS, next));
  if (elements.ticketCount) elements.ticketCount.textContent = ticketCount;
  // Re-grow/shrink the block from the same starting seat when the count changes.
  if (cinema && anchorSeat) {
    selectBlockInScene(contiguousBlock(anchorSeat.row, anchorSeat.number, Math.min(ticketCount, MAX_TICKETS)));
  } else {
    renderBooking();
  }
}

// Replace the engine's single-seat tap + hover with block behaviour. These run on
// the CinemaScene *instance*, so the engine file stays untouched; its event handlers
// call `this.pickSeat(...)` / `this.updateHover(...)`, which now point here.
function installBlockBehaviour() {
  cinema.pickSeat = function pickSeatBlock(event) {
    const seat = this.getSeatFromPointer(event);
    if (!seat) return;
    if (seat.status === 'occupied') {
      this.callbacks.onUnavailable?.(seat);
      return;
    }
    // Tapping inside the current group clears it.
    if (this.selectedSeats.has(seat.id)) {
      anchorSeat = null;
      clearSelectionInScene();
      return;
    }
    anchorSeat = seat;
    selectBlockInScene(contiguousBlock(seat.row, seat.number, Math.min(ticketCount, MAX_TICKETS)));
  };

  cinema.updateHover = function updateHoverBlock(event) {
    if (this.isSeatView) return;
    const seat = this.getSeatFromPointer(event);
    const nextSeat = seat && seat.status === 'available' ? seat : null;
    const block = nextSeat
      ? contiguousBlock(nextSeat.row, nextSeat.number, Math.min(ticketCount, MAX_TICKETS))
      : [];

    // Restore the previous preview (leave selected seats alone), then paint the new one.
    previewSeats.forEach((s) => {
      if (!this.selectedSeats.has(s.id)) this.setSeatColor(s, SEAT_COLORS.available);
    });
    previewSeats = [];
    block.forEach((s) => {
      if (!this.selectedSeats.has(s.id)) this.setSeatColor(s, SEAT_COLORS.hover);
      previewSeats.push(s);
    });

    this.renderer.domElement.style.cursor = seat
      ? (seat.status === 'occupied' ? 'not-allowed' : 'pointer')
      : 'grab';
  };

  // Clear the preview when the pointer leaves the canvas.
  cinema.renderer.domElement.addEventListener('pointerleave', clearPreview);
}

function startScene(data) {
  allSeats = buildSeatLayout(data.seats);
  MAX_TICKETS = data.maxSeats || 5;
  ticketCount = Math.min(ticketCount, MAX_TICKETS);

  // (Re)build the neighbour index for block selection.
  seatByRowNum = new Map();
  allSeats.forEach((s) => seatByRowNum.set(s.row + ':' + s.number, s));

  cinema = new CinemaScene(elements.scene, allSeats, {
    maxSeats: MAX_TICKETS,
    onSelectionChange: (seats) => {
      selectedSeats = seats;
      renderBooking();
    },
    onUnavailable: (seat) => showToast(`Seat ${seat.id} is taken — pick another.`),
    onLimit: (max) => showToast(`You can pick up to ${max} seat${max === 1 ? '' : 's'}.`),
    onContextLost: () => showToast('The 3D view was paused by your device.'),
    onContextRestored: () => showToast('The 3D view is ready again.'),
  });

  installBlockBehaviour();
  restoreFromUrl();
  renderBooking();
}

// Coming from the 2D plan: ?seats=12,13,14 pre-selects those seats, and
// ?seat_view=13 flies the camera to that seat to show the view of the screen.
// Anything that does not match a free seat is ignored (the server re-checks at checkout).
function restoreFromUrl() {
  const params = new URLSearchParams(window.location.search);
  const ids = (params.get('seats') || '').split(',').map((id) => id.trim()).filter(Boolean);
  if (!ids.length || ids.length > MAX_TICKETS) return;

  const block = ids.map((id) => allSeats.find((s) => String(s.seatId) === id));
  if (block.some((s) => !s || s.status !== 'available')) return;

  ticketCount = block.length;
  if (elements.ticketCount) elements.ticketCount.textContent = ticketCount;
  anchorSeat = block[0];
  selectBlockInScene(block);

  const viewId = params.get('seat_view');
  const viewSeat = viewId && block.find((s) => String(s.seatId) === viewId);
  if (viewSeat) {
    // The engine's seat-view camera reads `selectedSeat`; the prototype never sets it.
    cinema.selectedSeat = viewSeat;
    cinema.previewSelectedSeat();
  }
}

function showSceneError(message) {
  if (!elements.scene) return;
  elements.scene.innerHTML = `
    <div class="scene-error">
      <strong>The 3D view could not start</strong>
      <span>${message}</span>
    </div>`;
}

// --- Boot -----------------------------------------------------------------------
const seatsUrl = sceneEl ? sceneEl.dataset.seatsUrl : null;

if (seatsUrl) {
  fetch(seatsUrl, { headers: { Accept: 'application/json' } })
    .then((res) => res.json())
    .then((data) => {
      if (!data.ok) throw new Error(data.error || 'Could not load seats.');
      try {
        startScene(data);
      } catch (err) {
        console.error('Cinema 3D could not start:', err);
        showSceneError('Try the latest Chrome or Safari with hardware acceleration enabled.');
      }
    })
    .catch((err) => {
      console.error('Seat data failed to load:', err);
      showSceneError('Seat availability could not be loaded. Please refresh.');
    });
}

// Panel controls
elements.reset?.addEventListener('click', () => cinema?.resetView());
elements.ticketMinus?.addEventListener('click', () => setTicketCount(ticketCount - 1));
elements.ticketPlus?.addEventListener('click', () => setTicketCount(ticketCount + 1));

// Continue to checkout: final client-side sanity check, then POST to PHP.
elements.form?.addEventListener('submit', (event) => {
  if (selectedSeats.length === 0) {
    event.preventDefault();
    showToast('Please pick at least one seat.');
    return;
  }
  if (wouldLeaveSingleGap(selectedSeats.map((s) => s.seatId))) {
    event.preventDefault();
    showToast('Please avoid leaving a single empty seat between booked seats.');
    return;
  }
  if (elements.form.dataset.authRole !== 'customer') {
    event.preventDefault();
    elements.loginNotice.hidden = false;
    if (elements.loginLink) {
      const returnTo = `${elements.form.dataset.bookingBase}&seats=${elements.seatsField.value}`;
      elements.loginLink.href = elements.form.dataset.loginBase + encodeURIComponent(returnTo);
    }
    elements.loginNotice.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }
  // Otherwise the form submits normally to checkout.php (server re-checks everything).
});
