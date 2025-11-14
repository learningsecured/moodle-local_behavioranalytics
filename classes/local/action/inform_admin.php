<?php
// This file is part of Moodle - https://moodle.org/.
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * Action: inform administrators via Moodle message.
 *
 * @package     local_behavioranalytics
 * @copyright   2025 Christopher Reimann
 * @license     https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_behavioranalytics\local\action;

use core_user;
use stdClass;

/**
 * Sends a message notification to site administrators when a high-risk
 * user profile is detected.
 *
 * This action uses Moodle’s core messaging API to send a plain-text
 * notification (`message_send()`) to all administrators returned by
 * {@see get_admins()}.
 *
 * The message provider must be registered in `db/messages.php` under the
 * name `risk_alert`.
 *
 * @package     local_behavioranalytics
 */
class inform_admin extends base {
    /** @var string Unique identifier for this action. */
    public const IDENT = 'inform_admin';

    /**
     * Returns the localised display name of this action.
     *
     * @return string Localised action name.
     */
    public static function get_name(): string {
        return get_string('action_inform_admin', 'local_behavioranalytics');
    }

    /**
     * Send a notification message to site administrators.
     *
     * @param stdClass $user Affected Moodle user.
     * @param int $score Computed risk score (0–100).
     * @param string $level Localised risk level label.
     * @return void
     */
    public function execute(stdClass $user, int $score, string $level): void {
        $admins = get_admins();
        $sender = core_user::get_noreply_user();

        $a = (object)[
            'username' => $user->username,
            'score'    => $score,
            'level'    => $level,
        ];

        foreach ($admins as $admin) {
            $msg = new \core\message\message();
            $msg->component = 'local_behavioranalytics';
            $msg->name = 'risk_alert';
            $msg->userfrom = $sender;
            $msg->userto = $admin;
            $msg->subject = get_string('adminalert_subject', 'local_behavioranalytics');
            $msg->fullmessage = get_string('adminalert_message', 'local_behavioranalytics', $a);
            $msg->fullmessageformat = FORMAT_PLAIN;
            $msg->notification = 1;

            message_send($msg);
        }
    }
}
