import shutil
import subprocess
import unittest
from pathlib import Path

FIXTURE = Path(__file__).parent / 'theme_fund_fixture.php'


@unittest.skipUnless(shutil.which('php'), 'php CLI is not available')
class ThemeFundTests(unittest.TestCase):
    def run_fixture(self, *args):
        return subprocess.run(['php', str(FIXTURE), *args], text=True, capture_output=True)

    def assertFixturePassed(self, response):
        self.assertEqual(response.returncode, 0, response.stderr or response.stdout)

    def test_api_lifecycle(self):
        self.assertFixturePassed(self.run_fixture())

    def test_dtp_fund_manual_mode(self):
        self.assertFixturePassed(self.run_fixture('manual'))

    def test_dtp_fund_api_mode(self):
        self.assertFixturePassed(self.run_fixture('api'))


if __name__ == '__main__':
    unittest.main()
