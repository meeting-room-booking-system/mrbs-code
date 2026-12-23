# Meeting Room Booking System
[https://meeting-room-booking-system.github.io/](https://meeting-room-booking-system.github.io/)

The Meeting Room Booking System (MRBS) is a PHP-based application for
booking meeting rooms (surprisingly!). I got annoyed with the piles of books
which were being used to book meetings. They were slow, hard to edit and only
at the reception desk. I thought that a nice web-based system would be much
nicer.

Some parts of this are based on WebCalender 0.9.4 by Craig Knudsen but there is now very little
which is similar. There are fundamental design goal differences between
WebCalendar and MRBS - WC is for individuals, MRBS is for meeting rooms.

## To Use

See [INSTALL.md](INSTALL.md) for installation instructions.

Once it's installed try going to `http://yourhost/mrbs/`.

If you're using the default authentication type (`db`) the first thing you'll
be prompted to do is to create an admin user. Once you've done that you'll
need to login using the credentials you've just specified.

Once you have logged in as an administrator you can click on "Rooms" and
create first an "Area", and then a "Room" within that area.

There are other ways to configure authentication in MRBS; see
[AUTHENTICATION.md](AUTHENTICATION.md) for a more complete description.

It should be pretty easy to adjust it to your corporate colours - you can
modify the themes under `Themes` or (preferably) copy an existing theme
to a new directory and modify the new theme.

See [LICENSE](LICENSE) for licensing info.

See [NEWS.md](NEWS.md) for a history of changes.

See [AUTHENTICATION.md](AUTHENTICATION.md) for information about user authentication/passwords.

## Requirements

- PHP 7.2.5 or above with MySQL and/or PostgreSQL support
- MySQL (5.5.3 and above) or PostgreSQL 8.2 or above
- Any web server that is supported by PHP

### Recommended

- The `intl` and `mbstring` PHP extensions.
- JavaScript-enabled browser
- PHP module connection to the server (also called SAPI) if you want to use any
	of the basic HTTP authentication schemes provided.

If you are considering porting MRBS to another database, see
[README.sqlapi.md](README.sqlapi.md).

## Sponsorship

If you feel able/willing to sponsor the project, the team would be very grateful. Sponsorship helps cover MRBS running
costs, such as developer tools and AI subscriptions. The maintainers decide together how it’s spent.
