#!/usr/bin/perl
# Regression test for $daemon_patt in scripts/zmdc.pl.in: dots in daemon names
# (such as zmfilter.pl or zmalarm-server.py) must be escaped so names like
# zmfilterXpl do not match as valid daemons.
use strict;
use warnings;
use FindBin;

my $path = "$FindBin::Bin/../../scripts/zmdc.pl.in";
open(my $fh, '<', $path) or die "Cannot read $path: $!";
my $src = do { local $/; <$fh> };
close($fh);

my ($daemons_decl) = $src =~ /(my \@daemons = \(.*?\);)/s
  or die "\@daemons declaration not found in $path";
my ($patt_line) = $src =~ /(my \$daemon_patt = [^\n]+;)/
  or die "\$daemon_patt line not found in $path";

my $daemon_patt;
$patt_line =~ s/^my\s+//;
eval "$daemons_decl\n$patt_line\n1;" or die "Failed to eval pattern: $@";

my $failures = 0;
sub check {
  my ($name, $ok) = @_;
  print(($ok ? 'ok' : 'FAIL') . " - $name\n");
  $failures++ if !$ok;
}

check('valid daemon zmfilter.pl matches', 'zmfilter.pl' =~ /^${daemon_patt}$/);
check('valid daemon zmc matches', 'zmc' =~ /^${daemon_patt}$/);
check('valid daemon zmalarm-server.py matches', 'zmalarm-server.py' =~ /^${daemon_patt}$/);
check('zmfilterXpl is rejected', 'zmfilterXpl' !~ /^${daemon_patt}$/);
check('zmcontrol_pl is rejected', 'zmcontrol_pl' !~ /^${daemon_patt}$/);
check('zmalarm-serverXpy is rejected', 'zmalarm-serverXpy' !~ /^${daemon_patt}$/);
exit($failures ? 1 : 0);
