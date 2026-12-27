"""Functional tests for the configuration administration pages."""
import html
import json
import re
from urllib.parse import urlsplit

from helpers import area_id, delete_area, find_form


class TestConfiguration:
  def test_admin_can_open_configuration_pages(self, admin):
    admin_page = admin.get("admin.php")
    assert re.search(r'<a href="[^"]*edit_config\.php(?:\?[^"]*)?">System configuration</a>',
                     admin_page)

    config_page = admin.get("edit_config.php")
    find_form(config_page, lambda attrs: "edit_config_handler.php" in (attrs.get("action") or ""))
    assert "SMTP connection" in config_page
    assert "Who receives email" in config_page
    assert "When to send email" in config_page
    assert "What to include" in config_page
    assert "Show the mini-calendars" in config_page
    assert "Last date on which bookings are allowed" in config_page

    area_defaults_page = admin.get("edit_area_defaults.php")
    find_form(area_defaults_page, lambda attrs: "edit_area_defaults_handler.php" in (attrs.get("action") or ""))

  def test_configuration_pages_are_admin_only(self, alice):
    assert "edit_config_handler.php" not in alice.get("edit_config.php")
    assert "edit_area_defaults_handler.php" not in alice.get("edit_area_defaults.php")

  def test_dynamic_stylesheets_render(self, admin):
    stylesheets = {
      "css/mrbs.css.php": ".unsupported_browser body > *",
      "css/mrbs-rtl.css.php": "direction: rtl;",
      "css/mrbs-print.css.php": "nav.arrow, nav.view"
    }
    for path, content in stylesheets.items():
      assert content in admin.get(path)

  def test_show_timeline_changes_refresh_script_url(self, admin):
    def refresh_url():
      page = admin.get("index.php")
      return html.unescape(re.search(
        r'<script src="([^"]*js/refresh\.js\.php[^"]*)"', page
      ).group(1))

    form = find_form(
      admin.get("edit_config.php"),
      lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
    )
    original = form["fields"].get("show_timeline")
    updated = "1" if original is None else None
    before_url = refresh_url()

    try:
      assert "Settings saved." in admin.submit(form, {"show_timeline": updated})
      saved_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert saved_form["fields"].get("show_timeline") == updated
      assert refresh_url() != before_url
    finally:
      form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(form, {"show_timeline": original})

  def test_common_settings_are_saved(self, admin):
    original_company = find_form(
      admin.get("edit_config.php"),
      lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
    )["fields"]["mrbs_company"]
    updated_company = original_company + " config test"

    try:
      form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      response = admin.submit(form, {"mrbs_company": updated_company})
      error = re.search(r'<p class="error">([^<]+)</p>', response)
      assert "Settings saved." in response, (
        "Unexpected save response: " + (error.group(1) if error else "no success confirmation")
      )

      saved_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert saved_form["fields"]["mrbs_company"] == updated_company
    finally:
      form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(form, {"mrbs_company": original_company})

  def test_system_timezone_is_independent_of_area_timezone(self, admin):
    config = find_form(
      admin.get("edit_config.php"),
      lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
    )
    original_timezone = config["fields"]["timezone"]
    original_company = config["fields"]["mrbs_company"]
    area = find_form(
      admin.get("edit_area.php?area=1"),
      lambda attrs: "edit_area_handler.php" in (attrs.get("action") or "")
    )
    original_area_timezone = area["fields"]["area_timezone"]
    system_timezone = "America/New_York"
    area_timezone = "Europe/London"

    try:
      assert "Settings saved." in admin.submit(config, {"timezone": system_timezone})
      admin.submit(area, {"area_timezone": area_timezone})
      area = find_form(
        admin.get("edit_area.php?area=1"),
        lambda attrs: "edit_area_handler.php" in (attrs.get("action") or "")
      )
      assert area["fields"]["area_timezone"] == area_timezone

      template = find_form(
        admin.get("edit_area_defaults.php"),
        lambda attrs: "edit_area_defaults_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(template, {"source_area": "1"})

      config = find_form(
        admin.get("edit_config.php?area=1"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert config["fields"]["timezone"] == system_timezone
      assert "Settings saved." in admin.submit(config, {"mrbs_company": original_company + " timezone test"})
      config = find_form(
        admin.get("edit_config.php?area=1"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert config["fields"]["timezone"] == system_timezone
    finally:
      template = find_form(
        admin.get("edit_area_defaults.php"),
        lambda attrs: "edit_area_defaults_handler.php" in (attrs.get("action") or ""),
        {"action": "reset"}
      )
      admin.submit(template)
      area = find_form(
        admin.get("edit_area.php?area=1"),
        lambda attrs: "edit_area_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(area, {"area_timezone": original_area_timezone})
      config = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(config, {"timezone": original_timezone, "mrbs_company": original_company})

  def test_email_settings_accept_display_names_and_reject_invalid_addresses(self, admin):
    form = find_form(
      admin.get("edit_config.php"),
      lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
    )
    original = {
      name: form["fields"][name]
      for name in ["mrbs_admin_email", "mail_from", "mail_recipients"]
    }
    valid = '"Doe, Jane" <jane@example.com>, John Smith <john@example.com>'
    from_address = 'Booking System <booking@example.com>'
    recipients = '"Doe, Doe" <jane@example.com>, John <john@example.com>'

    try:
      assert "Settings saved." in admin.submit(form, {
        "mrbs_admin_email": valid,
        "mail_from": from_address,
        "mail_recipients": recipients + ", John <john@example.com>"
      })
      form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert form["fields"]["mrbs_admin_email"] == valid
      assert form["fields"]["mail_from"] == from_address
      assert form["fields"]["mail_recipients"] == recipients

      for field in original:
        invalid_values = ["jane@example.com, invalid", ","]
        if field == "mail_from":
          invalid_values.insert(0, "")
        for invalid in invalid_values:
          response = admin.submit(form, {field: invalid})
          assert "One or more settings are invalid." in response
          form = find_form(
            admin.get("edit_config.php"),
            lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
          )
          assert form["fields"]["mrbs_admin_email"] == valid
          assert form["fields"]["mail_from"] == from_address
          assert form["fields"]["mail_recipients"] == recipients
    finally:
      form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(form, original)

  def test_public_url_and_default_language(self, admin):
    form = find_form(
      admin.get("edit_config.php"),
      lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
    )
    original = {
      name: form["fields"][name]
      for name in ["url_base", "default_language_tokens"]
    }
    new_base = admin.base.rstrip("/") + "/public'area"

    try:
      admin.http.headers["Accept-Language"] = "fr"
      before_page = admin.get("admin.php")
      before_datatables_url = html.unescape(re.search(
        r'<script src="([^"]*js/datatables\.js\.php[^"]*)"', before_page
      ).group(1))
      del admin.http.headers["Accept-Language"]

      response = admin.submit(form, {
        "url_base": new_base,
        "default_language_tokens": "fr"
      })
      assert "Settings saved." in response
      saved_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert saved_form["fields"]["url_base"] == new_base
      assert saved_form["fields"]["default_language_tokens"] == "fr"

      admin.http.headers["Accept-Language"] = "fr"
      page = admin.get("admin.php")
      datatables_url = html.unescape(re.search(
        r'<script src="([^"]*js/datatables\.js\.php[^"]*)"', page
      ).group(1))
      assert datatables_url != before_datatables_url
      parsed = urlsplit(datatables_url)
      datatables_js = admin.get(parsed.path + "?" + parsed.query)
      language_url = re.search(r'defaultOptions\.language = \{url: ("[^"]*")\}', datatables_js)
      assert json.loads(language_url.group(1)).startswith(new_base + "/jquery/datatables/")
      del admin.http.headers["Accept-Language"]

      language_page = admin.get("edit_config.php")
      language_select = re.search(
        r'<select\b[^>]*name="default_language_tokens"[^>]*>(.*?)</select>',
        language_page, re.DOTALL
      )
      assert language_select is not None
      assert re.search(r'<option\b[^>]*value=""', language_select.group(1))
      regional_form = find_form(
        language_page,
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      for regional_language in ["en-GB", "fr-CA"]:
        assert "Settings saved." in admin.submit(regional_form, {
          "default_language_tokens": regional_language
        })
        regional_form = find_form(
          admin.get("edit_config.php"),
          lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
        )
        assert regional_form["fields"]["default_language_tokens"] == regional_language
        assert "Settings saved." in admin.submit(regional_form, {})

      language_page = admin.get("edit_config.php")
      empty_language_form = find_form(
        language_page,
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert "Settings saved." in admin.submit(empty_language_form, {
        "default_language_tokens": ""
      })
      empty_language_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert empty_language_form["fields"]["default_language_tokens"] == ""

      fr_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert "Settings saved." in admin.submit(fr_form, {
        "default_language_tokens": "fr"
      })

      invalid_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      response = admin.submit(invalid_form, {
        "url_base": "javascript:alert(1)",
        "default_language_tokens": "not-a-language"
      })
      assert "One or more settings are invalid." in response
      assert "Public MRBS URL" in response
      assert "Default language" in response
      unchanged = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert unchanged["fields"]["url_base"] == new_base
      assert unchanged["fields"]["default_language_tokens"] == "fr"

      response = admin.submit(unchanged, {"url_base": ""})
      assert "Settings saved." in response
      empty_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert empty_form["fields"]["url_base"] == ""
    finally:
      admin.http.headers.pop("Accept-Language", None)
      form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(form, original)

  def test_area_defaults_apply_to_new_areas(self, admin):
    source_form = find_form(
      admin.get("edit_area.php?area=1"),
      lambda attrs: "edit_area_handler.php" in (attrs.get("action") or "")
    )
    expected_resolution = source_form["fields"]["area_res_mins"]
    template_form = find_form(
      admin.get("edit_area_defaults.php"),
      lambda attrs: "edit_area_defaults_handler.php" in (attrs.get("action") or "")
    )
    admin.submit(template_form, {"source_area": "1"})

    name = "CI UI Defaults"
    assert area_id(admin, name) is None
    new_area = None
    try:
      add_form = find_form(admin.get("admin.php"), lambda attrs: attrs.get("id") == "add_area")
      admin.submit(add_form, {"name": name})
      new_area = area_id(admin, name)
      assert new_area is not None

      new_area_form = find_form(
        admin.get(f"edit_area.php?area={new_area}"),
        lambda attrs: "edit_area_handler.php" in (attrs.get("action") or "")
      )
      assert new_area_form["fields"]["area_res_mins"] == expected_resolution
    finally:
      reset_form = find_form(
        admin.get("edit_area_defaults.php"),
        lambda attrs: "edit_area_defaults_handler.php" in (attrs.get("action") or ""),
        {"action": "reset"}
      )
      admin.submit(reset_form)
      if new_area is not None:
        delete_area(admin, new_area)

  def test_email_notification_settings_are_saved(self, admin):
    form = find_form(
      admin.get("edit_config.php"),
      lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
    )
    original = form["fields"].get("mail_on_change")
    updated = "1" if original is None else None

    try:
      response = admin.submit(form, {"mail_on_change": updated})
      assert "Settings saved." in response

      saved_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      assert saved_form["fields"].get("mail_on_change") == updated
    finally:
      form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(form, {"mail_on_change": original})

  def test_calendar_display_and_booking_limit_settings_are_saved(self, admin):
    before_page = admin.get("index.php")
    before_datepicker_url = re.search(
      r'<script src="([^"]*js/datepicker\.js\.php[^"]*)"', before_page
    ).group(1)
    before_refresh_url = re.search(
      r'<script src="([^"]*js/refresh\.js\.php[^"]*)"', before_page
    ).group(1)

    form = find_form(
      admin.get("edit_config.php"),
      lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
    )
    checkbox_names = [
      "display_mincals",
      "display_mincals_above",
      "mincals_week_numbers",
      "view_week_number",
      "show_slot_endtime",
      "show_timeline",
      "display_timezone",
      "style_weekends",
      "autoscroll",
      "always_offer_view_all",
      "prevent_booking_on_holidays",
      "prevent_booking_on_weekends",
      "min_booking_date_enabled",
      "max_booking_date_enabled"
    ]
    original_checkboxes = {
      name: form["fields"].get(name) for name in checkbox_names
    }
    original_dates = {
      name: form["fields"][name]
      for name in ["min_booking_date", "max_booking_date"]
    }
    original_monthly_details = form["fields"]["monthly_view_entries_details"]
    updated_checkboxes = {
      name: "1" if original is None else None
      for name, original in original_checkboxes.items()
    }
    updated_checkboxes["display_mincals"] = None
    updated_checkboxes["autoscroll"] = None
    updated_dates = {
      "min_booking_date": "2000-01-01",
      "max_booking_date": "2099-12-31"
    }
    updated_monthly_details = "description"

    try:
      response = admin.submit(form, {
        **updated_checkboxes,
        **updated_dates,
        "monthly_view_entries_details": updated_monthly_details
      })
      assert "Settings saved." in response

      saved_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      for name, value in updated_checkboxes.items():
        assert saved_form["fields"].get(name) == value
      assert saved_form["fields"]["min_booking_date"] == "2000-01-01"
      assert saved_form["fields"]["max_booking_date"] == "2099-12-31"
      assert saved_form["fields"]["monthly_view_entries_details"] == updated_monthly_details

      after_page = admin.get("index.php")
      after_datepicker_url = re.search(
        r'<script src="([^"]*js/datepicker\.js\.php[^"]*)"', after_page
      ).group(1)
      assert after_datepicker_url != before_datepicker_url
      parsed_datepicker_url = urlsplit(html.unescape(after_datepicker_url))
      datepicker_js = admin.get(
        parsed_datepicker_url.path + "?" + parsed_datepicker_url.query
      )
      assert "const div = $('.minicalendars');" not in datepicker_js

      after_refresh_url = re.search(
        r'<script src="([^"]*js/refresh\.js\.php[^"]*)"', after_page
      ).group(1)
      assert after_refresh_url != before_refresh_url
      parsed_refresh_url = urlsplit(html.unescape(after_refresh_url))
      refresh_js = admin.get(parsed_refresh_url.path + "?" + parsed_refresh_url.query)
      assert "const autoscroll = false;" in refresh_js

      invalid_date_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      response = admin.submit(invalid_date_form, {
        "max_booking_date_enabled": "1",
        "max_booking_date": "2099-02-30"
      })
      assert "One or more settings are invalid." in response
      assert "Last date on which bookings are allowed" in response

      range_form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      response = admin.submit(range_form, {
        "min_booking_date_enabled": "1",
        "min_booking_date": "2100-01-01",
        "max_booking_date_enabled": "1",
        "max_booking_date": "2099-12-31"
      })
      assert "One or more settings are invalid." in response
      assert "First date on which bookings are allowed" in response
      assert "Last date on which bookings are allowed" in response
    finally:
      form = find_form(
        admin.get("edit_config.php"),
        lambda attrs: "edit_config_handler.php" in (attrs.get("action") or "")
      )
      admin.submit(form, {
        **original_checkboxes,
        **original_dates,
        "monthly_view_entries_details": original_monthly_details
      })
