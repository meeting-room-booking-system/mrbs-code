"""Booking rules belong to the area of the room, and can't be avoided using a room in another area.

See GHSA-5pf5-jww2-c3ch.
"""
import pytest

from helpers import ROOM_A, area_id, delete_area, delete_room, edit_form, find_form, room_id, room_ids

AREA = "CI Strict Area"
ROOM = "CI Strict Room"
NAMES = ["CI Mixed Areas", "CI Strict Delete", "CI Strict Move", "CI Strict Series", "CI Loose Move"]


@pytest.fixture()
def strict_room(admin):
  """A room in an area which needs approval and doesn't allow bookings to be cancelled."""
  html = admin.get("admin.php")
  admin.submit(find_form(html, lambda a: a.get("id") == "add_area"), {"name": AREA})
  area = area_id(admin, AREA)
  html = admin.get(f"admin.php?area={area}")
  admin.submit(find_form(html, lambda a: a.get("id") == "add_room"), {"name": ROOM})
  room = room_id(admin, area, ROOM)
  html = admin.get(f"edit_area.php?area={area}")
  form = find_form(html, lambda a: "edit_area_handler" in (a.get("action") or ""))
  # The bookings used by these tests are in 2030, so are all within 1000 weeks
  admin.submit(form, {"area_approval_enabled": "on",
                      "area_min_delete_ahead_enabled": "on",
                      "area_min_delete_ahead_value": "1000",
                      "area_min_delete_ahead_units": "weeks"})
  yield room
  delete_room(admin, area, room)
  delete_area(admin, area)


@pytest.fixture(autouse=True)
def cleanup(admin, strict_room):
  """Removes the bookings made by a test, so that they can't affect the tests which follow."""
  yield
  for name in NAMES:
    # Admins aren't bound by the area's deletion policy
    for entry_id in admin.booking_ids(name):
      html = admin.get(f"view_entry.php?id={entry_id}")
      admin.submit(find_form(html, lambda a: "del_entry" in (a.get("action") or "")))
    assert admin.booking_ids(name) == []


def make_booking(client, name, rooms, extra=None):
  form = edit_form(client, f"year=2030&month=2&day=4&hour=10&minute=0&area=1&room={ROOM_A}")
  client.submit(form, {"name": name, **room_ids(*rooms), **(extra or {})})


def move_booking(client, entry_id, room, extra=None):
  form = edit_form(client, f"id={entry_id}")
  client.submit(form, {**room_ids(room), **(extra or {})})


def room_of(client, entry_id):
  return int(edit_form(client, f"id={entry_id}")["fields"]["rooms[]"][0])


class TestAreaRules:
  @pytest.mark.parametrize("strict_first", [False, True])
  def test_rooms_from_different_areas_rejected(self, alice, strict_room, strict_first):
    rooms = [strict_room, ROOM_A] if strict_first else [ROOM_A, strict_room]
    make_booking(alice, "CI Mixed Areas", rooms)
    assert alice.booking_ids("CI Mixed Areas") == []

  def test_cannot_delete(self, alice, strict_room):
    make_booking(alice, "CI Strict Delete", [strict_room])
    entry_id = alice.booking_id("CI Strict Delete")
    alice.http.post(alice.url("del_entry.php?area=1"),
                    data={"id": entry_id, "series": "0", "csrf_token": alice.csrf_token()})
    assert alice.booking_ids("CI Strict Delete") == [entry_id]

  def test_cannot_move_to_another_area(self, alice, strict_room):
    make_booking(alice, "CI Strict Move", [strict_room])
    entry_id = alice.booking_id("CI Strict Move")
    move_booking(alice, entry_id, ROOM_A)
    assert alice.booking_ids("CI Strict Move") == [entry_id]
    assert room_of(alice, entry_id) == strict_room

  def test_cannot_move_series_to_another_area(self, alice, strict_room):
    make_booking(alice, "CI Strict Series", [strict_room],
                 {"rep_type": "2", "rep_day[]": ["1"], "rep_end_date": "2030-02-18"})
    ids = alice.booking_ids("CI Strict Series")
    assert len(ids) == 3
    html = alice.get(f"view_entry.php?id={ids[0]}")
    href = find_form(html, lambda a: "edit_entry.php" in (a.get("action") or ""), {"edit_series": "1"})
    form = find_form(alice.submit(href), lambda a: "edit_entry_handler" in (a.get("action") or ""))
    alice.submit(form, room_ids(ROOM_A))
    assert alice.booking_ids("CI Strict Series") == ids
    assert all(room_of(alice, i) == strict_room for i in ids)

  def test_can_move_into_stricter_area(self, alice, strict_room):
    make_booking(alice, "CI Loose Move", [ROOM_A])
    move_booking(alice, alice.booking_id("CI Loose Move"), strict_room)
    entry_id = alice.booking_id("CI Loose Move")
    assert room_of(alice, entry_id) == strict_room
