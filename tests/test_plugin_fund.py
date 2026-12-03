import shutil
import subprocess
import unittest
from pathlib import Path

FIXTURE = Path(__file__).parent / 'plugin_fund_fixture.php'


@unittest.skipUnless(shutil.which('php'), 'php CLI is not available')
class PluginFundTests(unittest.TestCase):
    def run_fixture(self, *args):
        return subprocess.run(['php', str(FIXTURE), *args], text=True, capture_output=True)

    def assertFixturePassed(self, response):
        self.assertEqual(response.returncode, 0, response.stderr or response.stdout)

    def test_api_lifecycle(self):
        self.assertFixturePassed(self.run_fixture())

    def test_manual_mode(self):
        self.assertFixturePassed(self.run_fixture('manual'))

    def test_api_mode_uses_last_good_data(self):
        self.assertFixturePassed(self.run_fixture('api'))

    def test_api_mode_before_first_success_shows_manual(self):
        self.assertFixturePassed(self.run_fixture('pending'))


if __name__ == '__main__':
    unittest.main()
