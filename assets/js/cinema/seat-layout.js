// Turns the DB seat list (from api/seats.php) into the seat objects CinemaScene
// draws. CinemaScene is kept exactly as it was in the prototype, so it still wants
// { id, row, number, type, price, status, position:{x,y,z} }. We add `seatId`
// (the real database id) so the booking panel can post it back to PHP.
//
// Positions are computed here, not stored in the DB, so the backend stays simple.
// Our halls are a uniform 8 rows (A–H) of 10 seats side by side (no centre aisle),
// with one walkway between row F and row G — same as the 2D seat map.
// Row depth/height and the walkway live in hall-geometry.js.

import { rowY, rowZ } from './hall-geometry.js';

const SPACING = 1.05;   // distance between seat centres in a row
const SEATS_PER_ROW = 10;

// 'A' -> 0, 'B' -> 1, ... matches the step/platform tiers CinemaScene builds.
function rowIndexFromLabel(label) {
  return label.toUpperCase().charCodeAt(0) - 65;
}

export function buildSeatLayout(apiSeats) {
  // Work out how many seats each row actually has (defensive if a hall differs).
  const countsByRow = {};
  apiSeats.forEach((s) => {
    countsByRow[s.row] = Math.max(countsByRow[s.row] || 0, s.number);
  });

  return apiSeats.map((seat) => {
    const rowIndex = rowIndexFromLabel(seat.row);
    const count = countsByRow[seat.row] || SEATS_PER_ROW;
    const seatIndex = seat.number - 1; // 0-based position in the row

    // One continuous row, centred on x = 0.
    const x = (seatIndex - (count - 1) / 2) * SPACING;

    return {
      id: seat.id,              // "A1" — label used by the scene for display/lookup
      seatId: seat.seatId,      // real DB seat_id — posted back at checkout
      row: seat.row,
      number: seat.number,
      type: seat.type,          // "Standard" | "Premium" (display)
      typeRaw: seat.typeRaw,    // "standard" | "luxury" | "accessible"
      price: seat.price,        // kr, from the server
      status: seat.status,      // "available" | "occupied"
      position: {
        x,
        y: rowY(rowIndex),
        z: rowZ(rowIndex),
      },
    };
  });
}
