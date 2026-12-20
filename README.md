<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset=".github/assets/logo-dark.svg">
    <img src="resources/static/img/logo-full.svg" alt="INVOICER" width="232">
  </picture>
</p>

<p align="center">
  Open-source invoicing for people who want to own their business data.
</p>

<p align="center">
  <a href="https://github.com/AbhijithSebastian/INVOICER"><strong>Source code</strong></a>
  ·
  <a href="https://github.com/AbhijithSebastian/INVOICER/issues">Report an issue</a>
</p>

> [!WARNING]
> INVOICER is based on the InvoiceShelf 3.x alpha preview. It is ready for
> testing and feedback, but not for production data. Back up your data before
> you upgrade.

## Run your invoicing from one place

INVOICER is a self-hosted web application for creating invoices, tracking
payments and expenses, and keeping customer accounts organised. It is built for
freelancers and small businesses that want a focused workflow without giving up
control of their data.

- Create invoices and estimates, then export polished PDFs.
- Record payments and see what each customer still owes.
- Track expenses, taxes, and business reports.
- Schedule recurring invoices for repeat work.
- Give customers a portal for invoices, estimates, and payment history.
- Manage multiple companies and invite team members with scoped roles.
- Issue EN 16931 e-invoices: ZUGFeRD / Factur-X PDFs with the e-invoice XML
  embedded (3.x, with the official E-Invoicing module).

Optional official modules can add specialised features without making the core
application heavier.

### E-invoicing

INVOICER 3.x issues e-invoices to the European standard EN 16931 through
the official [E-Invoicing module](https://github.com/InvoiceShelf/module-e-invoicing):

- An invoice's PDF becomes a **ZUGFeRD / Factur-X** hybrid e-invoice, a
  PDF/A-3 file with the EN 16931 XML inside that accounting software reads.
  This meets the German B2B e-invoicing rules and is one of the formats the
  French reform accepts.
- The XML can also be downloaded on its own, for portals that take a file.
- Each invoice shows whether it qualifies and, if not, exactly what is missing.
- Tax types carry their EN 16931 tax category and units their UN/ECE unit code.

It needs the Gotenberg PDF driver. UBL formats (Peppol BIS Billing, XRechnung
UBL) and sending through Peppol are planned.

## Install INVOICER

INVOICER runs on PHP 8.4 or 8.5 and supports MySQL/MariaDB, PostgreSQL, and
SQLite. Docker includes the required application runtime.

Clone the repository and start the Docker development stack:

```bash
git clone https://github.com/AbhijithSebastian/INVOICER.git invoicer
cd invoicer
cp .env.example .env
./devenv
```

Open <http://invoiceshelf.test> and finish the setup wizard. See
[`docker/development`](docker/development/README.md) for the stack details.

For a traditional web-server installation, see the
[upstream manual installation guide](https://docs.invoiceshelf.com/install/manual.html).
Read the [upstream Docker guide](https://docs.invoiceshelf.com/install/docker.html)
before you run INVOICER on a public server.

## Learn and get help

- [Upstream InvoiceShelf documentation](https://docs.invoiceshelf.com/)
- [Upstream API reference](https://api-docs.invoiceshelf.com/)
- [Bug reports and feature requests](https://github.com/AbhijithSebastian/INVOICER/issues)

## Contribute

Code contributions are welcome. Start with the
[contribution guide](CONTRIBUTING.md) and use the development environment in
[`docker/development`](docker/development/README.md).

## Credits

INVOICER is a rebrand of [InvoiceShelf](https://github.com/InvoiceShelf/InvoiceShelf),
an open-source invoicing application. INVOICER is not affiliated with the
InvoiceShelf project.

## License

INVOICER is released under the
[GNU Affero General Public License v3.0](LICENSE).
