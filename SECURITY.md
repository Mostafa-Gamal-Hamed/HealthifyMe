# Security policy

HealthifyMe is an educational application and security portfolio, not a production health service. Only test instances you own or are explicitly authorized to assess.

Report security issues privately through GitHub's private vulnerability reporting feature if it is enabled. If it is unavailable, contact the repository owner privately before sharing details. Do not post credentials, personal information, exploit demonstrations or raw scanner output in public issues.

Use synthetic data and disposable databases. Do not deploy seeded demo accounts publicly. If a credential is exposed, revoke or rotate it first; deleting it from a current file does not remove it from Git history.

The required CI checks and DAST threshold are not to be bypassed to obtain a green result. Security fixes must be reviewed and retested. No guarantee of complete vulnerability coverage is made.
