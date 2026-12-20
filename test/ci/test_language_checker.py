"""The language file checker is restricted to authorised administrators."""
from helpers import Client, find_form


class TestLanguageChecker:
  def test_anon_and_non_allowlisted_admin_access_denied(self, anon, alice):
    assert "Language file checker" not in anon.get("check_language.php")
    assert "Language file checker" not in alice.get("check_language.php")
    otheradmin = Client()
    otheradmin.login("otheradmin")
    assert "Language file checker" not in otheradmin.get("check_language.php")

  def test_allowlisted_admin_can_open_checker(self, admin):
    html = admin.get("check_language.php")
    assert "Language file checker" in html
    find_form(html, lambda a: a.get("id") == "check_language_form")

  def test_path_traversal_selection_is_rejected(self, admin):
    html = admin.get("check_language.php")
    form = find_form(html, lambda a: a.get("id") == "check_language_form")
    html = admin.submit(form, {
      "submit": "Go",
      "langs[]": "../../../../etc/passwd",
      "csrf_token": admin.csrf_token(),
    })
    assert "root:x:" not in html
    assert "Language: ../../../../etc/passwd" not in html

  def test_invalid_csrf_token_is_rejected(self, admin):
    response = admin.http.post(
      admin.url("check_language.php"),
      data={
        "submit": "Go",
        "langs[]": "fr",
        "csrf_token": "0" * 64,
      },
    )
    assert response.status_code == 200
    assert "Language: fr" not in response.text

  def test_dry_run_reports_language_without_updating(self, admin):
    html = admin.get("check_language.php")
    form = find_form(html, lambda a: a.get("id") == "check_language_form")
    html = admin.submit(form, {
      "submit": "Go",
      "langs[]": ["fr"],
      "update": "on",
      "dry_run": "on",
      "csrf_token": admin.csrf_token(),
    })
    assert "Language: fr" in html
    assert "Dry run" in html
