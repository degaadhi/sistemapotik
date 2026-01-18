import { db } from '../src/lib/db'
import bcrypt from 'bcryptjs'

async function main() {
  console.log('Seeding database...')

  // Hash passwords
  const adminPassword = await bcrypt.hash('admin123', 10)
  const apotekerPassword = await bcrypt.hash('apotek123', 10)

  // Create or update admin user
  const admin = await db.user.upsert({
    where: { email: 'admin@apotik.com' },
    update: {},
    create: {
      email: 'admin@apotik.com',
      name: 'Admin Apotik',
      password: adminPassword,
      role: 'admin',
      isActive: true,
    },
  })

  console.log('Created/Updated admin:', admin.email)

  // Create or update apoteker user
  const apoteker = await db.user.upsert({
    where: { email: 'apoteker@apotik.com' },
    update: {},
    create: {
      email: 'apoteker@apotik.com',
      name: 'Apoteker Utama',
      password: apotekerPassword,
      role: 'apoteker',
      isActive: true,
    },
  })

  console.log('Created/Updated apoteker:', apoteker.email)

  console.log('Seeding completed!')
}

main()
  .catch((e) => {
    console.error(e)
    process.exit(1)
  })
  .finally(async () => {
    await db.$disconnect()
  })
