"""Booking with booking emails turned on, which changes how bookings are saved as well as what is sent.

These run against the second instance, which has emails turned on (see config-mail.inc.php).  on_new and on_change are left at
their defaults, so emails are sent for new bookings but not for changed ones.
"""
import email
import os
import subprocess
import time

import pytest

from helpers import NOBASE_URL, ROOM_A, Client, edit_form, find_form, room_ids
from test_area_rules import strict_room  # noqa: F401 (a fixture)

MAIL_CONTAINER = os.environ.get("MRBS_MAIL_CONTAINER")
PREFIX = "CI Email"
NO_REPEAT = "0"
WEEKLY = {"rep_type": "2", "rep_day[]": ["1"], "rep_end_date": "2030-03-18"}

pytestmark = pytest.mark.skipif(not (NOBASE_URL and MAIL_CONTAINER),
                                reason="needs an instance with booking emails turned on")


def in_container(*command):
  return subprocess.run(["docker", "exec", MAIL_CONTAINER, *command], capture_output=True, check=True).stdout


def sent_about(name):
  """Returns the number of emails sent which mention the booking called name."""
  count = 0
  for path in in_container("find", "/tmp", "-maxdepth", "1", "-name", "mail.*").decode().split():
    message = email.message_from_bytes(in_container("cat", path))
    bodies = [part.get_payload(decode=True) for part in message.walk() if not part.is_multipart()]
    count += any(name.encode() in body for body in bodies)
  return count


def wait_for_email(name):
  # Emails are sent after the response, so may not have arrived yet
  for _ in range(50):
    if sent_about(name):
      return True
    time.sleep(0.2)
  return False


@pytest.fixture()
def booker():
  client = Client(NOBASE_URL)
  client.login("alice")
  return client


@pytest.fixture()
def name(request, admin):
  """A booking name unique to the test.  Its bookings are removed afterwards."""
  name = f"{PREFIX} {request.node.name}"
  yield name
  for entry_id in admin.booking_ids(name):
    html = admin.get(f"view_entry.php?id={entry_id}")
    admin.submit(find_form(html, lambda a: "del_entry" in (a.get("action") or "")))


def make_booking(client, name, room=ROOM_A, extra=None):
  form = edit_form(client, f"year=2030&month=3&day=4&hour=14&minute=0&area=1&room={ROOM_A}")
  client.submit(form, {"name": name, **room_ids(room), **(extra or {})})


def edit_booking(client, query, changes, room=ROOM_A):
  client.submit(edit_form(client, query), {**room_ids(room), **changes})


def test_new_booking_sends_email(booker, name):
  make_booking(booker, name)
  assert len(booker.booking_ids(name)) == 1
  assert wait_for_email(name)


def test_change_sends_no_email_by_default(booker, name):
  make_booking(booker, name)
  assert wait_for_email(name)
  edit_booking(booker, f"id={booker.booking_id(name)}", {"name": name + " changed"})
  assert len(booker.booking_ids(name + " changed")) == 1
  # A later new booking gives an email for the change time to arrive
  make_booking(booker, name + " later", extra={"start_seconds": "57600", "end_seconds": "61200"})
  assert wait_for_email(name + " later")
  assert not sent_about(name + " changed")


def test_edit_series(booker, name):
  make_booking(booker, name, extra=WEEKLY)
  entry_id = booker.booking_id(name)
  edit_booking(booker, f"id={entry_id}&edit_series=1", {"name": name + " renamed"})
  assert len(booker.booking_ids(name + " renamed")) == 3
  assert len(booker.booking_ids(name)) == 3  # the search also finds the new name


def test_edited_occurrence_stays_in_series(booker, name):
  make_booking(booker, name, extra=WEEKLY)
  ids = booker.booking_ids(name)
  edit_booking(booker, f"id={ids[1]}", {"name": name + " changed"})
  html = booker.get(f"view_entry.php?id={booker.booking_id(name + ' changed')}")
  # Only a member of a series can have its series edited
  find_form(html, lambda a: "edit_entry.php" in (a.get("action") or ""), {"edit_series": "1"})


def test_change_series_to_single_booking(booker, name):
  make_booking(booker, name, extra=WEEKLY)
  entry_id = booker.booking_id(name)
  edit_booking(booker, f"id={entry_id}&edit_series=1", {"name": name + " single", "rep_type": NO_REPEAT})
  assert len(booker.booking_ids(name + " single")) == 1
  assert len(booker.booking_ids(name)) == 1


def test_uncancellable_booking_is_not_copied(booker, name, strict_room):
  make_booking(booker, name, room=strict_room)
  entry_id = booker.booking_id(name)
  edit_booking(booker, f"id={entry_id}", {})
  assert booker.booking_ids(name) == [entry_id]
