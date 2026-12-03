// Shared hall measurements for the 3D room. Both seat-layout.js (where the seats
// stand) and CinemaScene.js (the stepped floor under them) read these numbers, so
// the walkway and the seats can never drift apart.
//
// Layout copies the 2D seat map: 8 rows (A–H) of 10 seats side by side with NO
// centre aisle, and one cross walkway between row F and row G.

export const ROW_DEPTH = 1.6;      // front-to-back distance between rows
export const ROW_RISE = 0.36;      // how much each row is higher than the one in front
export const FIRST_ROW_Z = -4.7;   // z position of row A

// The walkway sits after this row index (0 = A ... 5 = F), i.e. between F and G.
export const WALKWAY_AFTER_ROW = 5;
export const WALKWAY_DEPTH = 1.4;  // extra depth of the walkway

// How far a row is pushed back by the walkway (rows behind it only).
export function walkwayOffset(rowIndex) {
  return rowIndex > WALKWAY_AFTER_ROW ? WALKWAY_DEPTH : 0;
}

export function rowZ(rowIndex) {
  return FIRST_ROW_Z + rowIndex * ROW_DEPTH + walkwayOffset(rowIndex);
}

export function rowY(rowIndex) {
  return -0.1 + rowIndex * ROW_RISE;
}
