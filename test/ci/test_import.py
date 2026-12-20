"""Calendar import escapes location names in its progress messages."""
from html import escape

from helpers import area_id, delete_area, delete_room, find_form, room_id


def test_import_escapes_created_area_and_room(admin):
  area = "CI A <img src=x>"
  room = "CI R <svg a=b>"
  calendar = "\r\n".join([
    "BEGIN:VCALENDAR",
    "VERSION:2.0",
    "PRODID:-//MRBS//Security test//EN",
    "BEGIN:VEVENT",
    "UID:ci-import-location@example.com",
    "DTSTAMP:20300101T000000Z",
    "DTSTART:20300114T090000Z",
    "DTEND:20300114T100000Z",
    "SUMMARY:CI import location",
    f"LOCATION:{area}/{room}",
    "END:VEVENT",
    "END:VCALENDAR",
    "",
  ])
  html = admin.get("import.php")
  form = find_form(html, lambda a: a.get("enctype") == "multipart/form-data")
  fields = {
    **form["fields"],
    "source_type": "file",
    "import": "Import",
    "ignore_location": "0",
    "area_room_order": "area_room",
    "area_room_delimiter": "/",
    "area_room_create": "1",
    "import_past": "1",
  }
  assert area_id(admin, escape(area)) is None
  try:
    response = admin.http.post(
      admin.url(form["attrs"]["action"]),
      data=fields,
      files={"upload_file": ("location.ics", calendar, "text/calendar")},
    )
    assert response.status_code == 200
    assert f"Creating new area: '{escape(area)}'" in response.text
    assert f"Creating new room: '{escape(room)}'" in response.text
    assert area not in response.text
    assert room not in response.text
    new_area = area_id(admin, escape(area))
    assert new_area is not None
    assert room_id(admin, new_area, escape(room)) is not None
  finally:
    new_area = area_id(admin, escape(area))
    if new_area is not None:
      new_room = room_id(admin, new_area, escape(room))
      if new_room is not None:
        delete_room(admin, new_area, new_room)
      delete_area(admin, new_area)
      assert area_id(admin, escape(area)) is None
