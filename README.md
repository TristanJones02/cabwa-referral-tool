# CABWA Information and Referral Tool

A WordPress prototype for the Citizens Advice Bureau of WA: a public legal help finder, a staff referral workspace and a directory of WA community legal centres, built as a Murdoch University project.

- `plugins/cabwa-core`: the data model, matching, blocks, wp-admin screens, reports and emails
- `themes/cabwa`: the block theme
- `seed/`: setup script and the directory data (38 organisations, 26 information links)
- `docs/`: System Design and Implementation, and Technical Overview

## Run it locally

Needs Docker and Node 20+.

```bash
npm install
npm run start
npm run setup
npm run seed
```

The site runs at http://localhost:8892. Emails are written to `local-env/mail-log/` instead of being sent.
