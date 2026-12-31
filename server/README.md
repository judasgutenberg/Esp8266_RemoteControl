## Files for a Server

These files are intended to be placed on a server running some sort of web daemon, PHP, and MySQL (or MariaSQL).  I like that tech stack because the setup is easy, the performance is fine, and the stack is mature enough that updates don't generally break things.

The server does not have to run the Linux operating system unless you are planning on using utilities that depend on some shell scripts such as full_sql_backup.sh (though they could be made to work on non-Linux OSes).

Wherever you end up placing your server backend, the firmware will need to be flashed with the correct server information (found in config.cpp file, though this can be overridden numerous ways with configuration placed in a LittleFS file system, in a FRAM or an EEPROM, or in the EEPROM on an I2C slave).

Note: none of these files require compilation or other framework-mandated hassles.  If you're anything like me, you often abandon potential code solutions that seem useful the moment they start requiring Node.js or Composer.  Why should a simple app require a whole gigabyte of Javascript libraries? It's madness, yet somehow developers have come to accept this as normal.

There is, though, a framework in this code of a sort. It makes it easy for me to create editors for database entities or to display HTML lists from SQL queries.  Such queries can even be made to refire periodically to automatically update frontend data displays and can include live searches, all configurable via a PHP array of associative arrays.
